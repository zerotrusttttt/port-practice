<?php
function asset(string $source): string {
    $folder = __DIR__.'/../public/assets/';
    $min = preg_replace('/\.(js|css)$/', '.min.$1', $source);
    $name = is_file($folder.$min) && filemtime($folder.$min) >= filemtime($folder.$source) ? $min : $source;
    return '/assets/'.$name.'?v='.filemtime($folder.$name);
}

function e(?string $text): string {
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(string $key): string {
    $value = $_POST[$key] ?? $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function go(string $path, string $message=''): never {
    if ($message) $_SESSION['notice'] = $message;
    header('Location: '.$path, true, 303);
    exit;
}

function csrf(): string {
    return '<input type="hidden" name="token" value="'.$_SESSION['csrf'].'">';
}

function limitRequests(string $context, int $max): void {
    $key = hash('sha256',$context.$_SERVER['REMOTE_ADDR']);
    query('DELETE FROM limits WHERE expires <= NOW()');
    query('INSERT INTO limits VALUES(?,1,NOW()+INTERVAL 5 MINUTE)
        ON DUPLICATE KEY UPDATE hits=hits+1',[$key]);
    if (query('SELECT hits FROM limits WHERE fingerprint=?',[$key])->fetchColumn() > $max) {
        throw new DomainException('Слишком много попыток. Попробуйте через пять минут.');
    }
}

function requiredText(string $name,int $max): string {
    $text = field($name);
    if ($text === '' || mb_strlen($text) > $max) {
        throw new DomainException('Проверьте обязательные поля и длину текста.');
    }
    return $text;
}

function account(): ?array {
    if (!isset($_SESSION['uid'])) return null;
    $user = query('SELECT id,email,role,revision FROM users WHERE id=? AND active=1',[$_SESSION['uid']])->fetch();
    if (!$user || $user['revision'] !== $_SESSION['revision'] || time()-$_SESSION['seen'] > 1800) {
        unset($_SESSION['uid']);
        return null;
    }
    $_SESSION['seen'] = time();
    return $user;
}

function routeSlug(string $title): string {
    $letters = mb_str_split('абвгдеёжзийклмнопрстуфхцчшщъыьэюя');
    $latin = explode(',', 'a,b,v,g,d,e,yo,zh,z,i,y,k,l,m,n,o,p,r,s,t,u,f,h,ts,ch,sh,sch,,y,,e,yu,ya');
    $base = strtr(mb_strtolower($title), array_combine($letters,$latin));
    return trim(substr(preg_replace('/[^a-z0-9]+/', '-', $base),0,100),'-') ?: 'news';
}

function renderDate(string $date): string {
    $months = explode(' ','января февраля марта апреля мая июня июля августа сентября октября ноября декабря');
    $stamp = strtotime($date);
    return date('j',$stamp).' '.$months[date('n',$stamp)-1].' '.date('Y',$stamp);
}

function feed(int $count, int $page=1, string $search='', string $month=''): array {
    $where = 'published=1';
    $args = [];
    if ($search !== '') {
        $where .= ' AND (LOCATE(?,title)>0 OR LOCATE(?,summary)>0 OR LOCATE(?,body)>0)';
        $args = [$search,$search,$search];
    }
    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)) {
        $where .= " AND DATE_FORMAT(published_at,'%Y-%m')=?";
        $args[] = $month;
    }
    $offset = ($page-1)*$count;
    $limit = $count+1;
    return query("SELECT id,slug,title,summary,published_at,alt,picture IS NOT NULL AS illustrated
        FROM news WHERE $where ORDER BY published_at DESC,id DESC LIMIT $limit OFFSET $offset",$args)->fetchAll();
}

function paragraphs(string $value): string {
    return '<p>'.implode('</p><p>',array_map('e',preg_split('/\R+/u',$value))).'</p>';
}

function icon(string $name='arrow'): string {
    $paths = [
        'arrow'=>'M5 12h14m-7-7 7 7-7 7',
        'up'=>'M6 18 18 6M6 6h12v12',
        'down'=>'M12 5v14m-7-7 7 7 7-7',
        'menu'=>'M3 7h18M3 17h18',
        'support'=>'M3 14v-3a9 9 0 0 1 18 0v6a4 4 0 0 1-4 4h-5M3 12h4v6H5a2 2 0 0 1-2-2zM21 12h-4v6h4',
        'networks'=>'M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4m-6 4v-4h12v4',
        'servers'=>'M3 3h18v7H3zM3 14h18v7H3zM6 6.5h2M6 17.5h2',
        'workplaces'=>'M2 4h20v13H2zM12 17v4M7 21h10',
        'plus'=>'M4 12h16M12 4v16',
        'phone'=>'M5 3h4l2 5-3 2q2 4 6 6l2-3 5 2v4q0 2-2 2C11 21 3 13 3 5q0-2 2-2Z',
    ];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="'.$paths[$name].'"/></svg>';
}
