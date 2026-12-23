<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && preg_match('~^/assets/[a-zA-Z0-9._-]+$~D',$path) && is_file(__DIR__.$path)) {
    $file = __DIR__.$path;
    $type = match(pathinfo($file, PATHINFO_EXTENSION)) {
        'woff2'=>'font/woff2','js'=>'application/javascript','css'=>'text/css',
        'webp'=>'image/webp','svg'=>'image/svg+xml',default=>'text/plain'
    };
    header('Content-Type: '.$type);
    header('Cache-Control: public, max-age=604800');
    readfile($file);
    exit;
}
require __DIR__.'/../src/db.php';
require __DIR__.'/../src/helpers.php';
require __DIR__.'/../src/actions.php';
set_exception_handler(function(Throwable $error) {
    error_log((string)$error);
    http_response_code(500);
    echo 'Не удалось обработать запрос. Попробуйте позже.';
});
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
$base = rtrim(setting('APP_URL','http://127.0.0.1:8097'),'/');
$pages = [
    '/'=>'Главная','/services'=>'Услуги','/news'=>'Новости','/contacts'=>'Контакты',
    '/sitemap'=>'Карта сайта','/admin'=>'Редакция',
];
$services = query('SELECT * FROM services ORDER BY position')->fetchAll(PDO::FETCH_UNIQUE);
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /feed\nSitemap: $base/sitemap.xml\n";
    exit;
}
if ($path === '/sitemap.xml' || $path === '/sitemap') {
    $links = array_diff_key($pages,['/admin'=>true]);
    foreach ($services as $key=>$service) $links['/services/'.$key]=$service['title'];
    foreach (query('SELECT slug,title FROM news WHERE published=1 ORDER BY published_at DESC') as $story) {
        $links['/news/'.$story['slug']]=$story['title'];
    }
    if ($path === '/sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($links as $url=>$name) echo '<url><loc>'.e($base.$url).'</loc></url>';
        echo '</urlset>';
        exit;
    }
}
session_name('port_session');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true,
    'cookie_secure'=>str_starts_with($base,'https://')]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$user = account();
$error = '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        handlePost($path,$user);
    } catch (DomainException|PDOException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        if ($ex instanceof PDOException && $ex->getCode() !== '23000') throw $ex;
        $error = $ex instanceof DomainException ? $ex->getMessage() : 'Такая запись уже существует.';
        http_response_code(422);
    }
}
session_write_close();
if (preg_match('~^/picture/(\d+)$~',$path,$matches)) {
    $image=query('SELECT picture FROM news WHERE id=? AND (published=1 OR ?=1)',[$matches[1],(int)(bool)$user])->fetchColumn();
    if (!$image) { http_response_code(404); exit; }
    header('Content-Type: image/webp');
    echo $image;
    exit;
}
$search = mb_substr(field('q'),0,100);
$month = field('month');
$page = max(1,min(100000,(int)field('page')));
if ($path==='/news' || $path==='/feed') {
    $stories=feed(4,$page,$search,$month);
    $more=count($stories)>4;
    $stories=array_slice($stories,0,4);
    if ($path==='/feed') {
        header('Content-Type: application/json');
        echo json_encode(['stories'=>$stories,'more'=>$more],JSON_THROW_ON_ERROR);
        exit;
    }
}
$active=$path;
$title=$pages[$path] ?? '';
$description = 'Порт · ИТ-поддержка офисов в Краснодаре. Настройка рабочих мест, серверов и сетей, помощь при переезде.';
$photo = '/assets/rack-1440.webp';
if ($path==='/') $title='ИТ-поддержка для бизнеса в Краснодаре';
if ($path==='/services') $description='Выберите услугу для своего офиса. Поддержка сотрудников, обслуживание серверов, сети и подготовка рабочих мест.';
if ($path==='/contacts') $description='Связь с командой «Порт» в Краснодаре. Оставьте заявку на обслуживание офиса.';
if ($path==='/news') $description='Новости и инструкции «Порт» по настройке офисного оборудования, сетей и обслуживанию рабочих мест.';
if (preg_match('~^/services/([a-z-]+)$~',$path,$match) && isset($services[$match[1]])) {
    $active='/services';
    $item=$services[$match[1]];
    $title=$item['title'];
    $description=$item['summary'];
} elseif (preg_match('~^/news/([a-z0-9-]+)$~',$path,$match)) {
    $item=query('SELECT id,title,summary,body,published_at,alt,picture IS NOT NULL AS illustrated FROM news WHERE slug=? AND published=1',[$match[1]])->fetch();
    if ($item) {
        $active='/news';
        $title=$item['title'];
        $description=$item['summary'];
        if ($item['illustrated']) $photo='/picture/'.$item['id'];
    }
}
if (!$title) {
    http_response_code(404);
    $title='Страница не найдена';
    $active='404';
}
$ga = setting('GA_ID');
$analytics = preg_match('/^G-[A-Z0-9]+$/',$ga) && $path!=='/admin';
require __DIR__.'/../src/layout.php';
