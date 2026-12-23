<?php
require __DIR__.'/../src/db.php';
$email = setting('ADMIN_EMAIL','admin@port.test');
$pass = setting('ADMIN_PASSWORD');
if (strlen($pass) < 12 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Set ADMIN_EMAIL and ADMIN_PASSWORD (12+ characters) before installation.\n");
}
foreach(explode(';',file_get_contents(__DIR__.'/../data/schema.sql')) as $sql) {
    if (trim($sql)) db()->exec($sql);
}
db()->beginTransaction();
query("INSERT INTO users(email,password_hash,role) VALUES(?,?,'admin') ON DUPLICATE KEY UPDATE id=id",
    [$email,password_hash($pass,PASSWORD_DEFAULT)]);
$catalog = simplexml_load_file(__DIR__.'/../data/services.xml', options: LIBXML_NONET);
if (!$catalog) throw new RuntimeException('Invalid catalog');
$position = 0;
foreach($catalog->service as $service) {
    $slug = (string)$service['slug'];
    if (!preg_match('/^[a-z-]+$/',$slug) || !$service->title || !$service->body) {
        throw new RuntimeException('Invalid service');
    }
    query('INSERT INTO services(slug,position,title,summary,body) VALUES(?,?,?,?,?) AS incoming
        ON DUPLICATE KEY UPDATE title=incoming.title, position=incoming.position, summary=incoming.summary, body=incoming.body',
        [$slug,++$position,(string)$service->title,(string)$service->summary,(string)$service->body]);
}
if (!query('SELECT COUNT(*) FROM news')->fetchColumn()) {
    foreach (require __DIR__.'/../data/news.php' as $i => $story) {
        $story[] = date('Y-m-d H:i:s',strtotime('-'.(1+7*$i).' days'));
        query('INSERT INTO news(slug,title,summary,body,published_at,published) VALUES(?,?,?,?,?,1)', $story);
    }
}
db()->commit();
echo "Site ready.\n";
