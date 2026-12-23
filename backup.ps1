param([switch]$Verify)
$ErrorActionPreference = 'Stop'
$tools = Join-Path $env:TEMP 'port-pm09/mysql-8.4.11-winx64/bin'
$store = Join-Path $env:LOCALAPPDATA 'PortPM09'
$folder = Join-Path $store 'backups'
New-Item -ItemType Directory -Force $folder | Out-Null
$file = Join-Path $folder ("port-" + (Get-Date -Format 'yyyyMMdd-HHmmss-fff') + ".sql")
$previous = $env:MYSQL_PWD
try {
    $env:MYSQL_PWD = (Get-Content "$store/credentials.txt")[0]
    $connection = @('--no-defaults','--host=127.0.0.1','--port=33917','--user=root','--default-character-set=utf8mb4')
    & "$tools/mysqldump.exe" @connection --single-transaction --hex-blob --no-tablespaces --set-gtid-purged=OFF "--result-file=$file.partial" port
    if ($LASTEXITCODE) {throw 'Backup failed'}
    Move-Item -LiteralPath "$file.partial" -Destination $file
    Write-Output $file
    if ($Verify) {
        $test = 'verify_' + [guid]::NewGuid().ToString('N')
        $mysql = "$tools/mysql.exe"
        & $mysql @connection -e "CREATE DATABASE $test CHARACTER SET utf8mb4"
        if ($LASTEXITCODE) {throw 'Cannot create test database'}
        try {
            $source = $file.Replace('\','/')
            & $mysql @connection $test -e "source $source"
            if ($LASTEXITCODE) {throw 'Restore failed'}
            foreach ($table in 'services','news','users','feedback','audit','limits') {
                $same = & $mysql @connection -N -B -e "SELECT (SELECT COUNT(*) FROM port.$table)=(SELECT COUNT(*) FROM $test.$table)"
                if ($LASTEXITCODE -or $same -ne '1') {throw "Mismatch: $table"}
            }
            Write-Output 'Restore verified in a separate database.'
        } finally {
            & $mysql @connection -e "DROP DATABASE $test"
        }
    }
} finally {
    $env:MYSQL_PWD = $previous
}
