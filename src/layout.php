<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Порт</title>
<meta name="description" content="<?= e($description) ?>">
<meta name="keywords" content="ИТ-обслуживание, поддержка офиса, сети, Краснодар">
<meta property="og:locale" content="ru_RU">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:type" content="<?= isset($item['published_at'])?'article':'website' ?>">
<meta property="og:url" content="<?= e($base.$path) ?>">
<meta property="og:image" content="<?= e($base.$photo) ?>">
<link rel="canonical" href="<?= e($base.$path) ?>">
<?php if ($active==='/admin'||$active==='404'||$search||$month): ?><meta name="robots" content="noindex"><?php endif ?>
<link rel="icon" href="/assets/port.svg">
<link rel="preload" href="/assets/manrope-cyrillic-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
<script defer src="<?= asset('app.js') ?>"></script>
<?php if ($path==='/services'||$path==='/contacts'): ?>
<script defer src="/assets/jquery.min.js"></script>
<script defer src="<?= asset('forms.js') ?>"></script>
<?php endif ?>
<?php if ($analytics): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= $ga ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments)}
gtag('js', new Date());
gtag('config','<?= $ga ?>');
<?php if ($notice && $path==='/contacts'): ?>gtag('event','generate_lead');<?php endif ?>
<?php if (isset($item['published_at'])): ?>gtag('event','view_news');<?php endif ?>
</script>
<?php endif ?>
</head>
<body>
<?php function logo(): void { ?>
<a class="logo" href="/" aria-label="Порт, главная"><img src="/assets/port.svg" width="36" height="36" alt="">Порт</a>
<?php } ?>
<header>
    <div class="wrap bar">
        <?php logo() ?>
        <nav id="navigation" aria-label="Основное меню">
        <?php foreach (array_slice($pages,0,4,true) as $url=>$label): ?>
            <a href="<?= $url ?>" <?= $active===$url?'aria-current="page"':'' ?>><?= $label ?></a>
        <?php endforeach ?>
        </nav>
        <a class="btn dark" href="/contacts#request">Связаться <?= icon('up') ?></a>
        <button id="menu" aria-label="Меню" aria-expanded="false" aria-controls="navigation"><?= icon('menu') ?></button>
    </div>
</header>
<main>
<?php if ($notice || $error): ?><div class="wrap notice" role="alert"><?= e($notice ?: $error) ?></div><?php endif ?>
<?php if ($active === '/admin'): require __DIR__.'/admin.php';
elseif ($active==='404'): ?>
    <div class="wrap section"><h1><?= $title ?></h1><a class="link" href="/">Вернуться на главную <?= icon() ?></a></div>
<?php elseif (isset($item) && $item): ?>
    <article class="wrap section reading">
        <a class="link" href="<?= $active ?>">← <?= $pages[$active] ?></a>
        <h1><?= e($title) ?></h1>
        <?php if (isset($item['published_at'])): ?><small><?= renderDate($item['published_at']) ?></small><?php endif ?>
        <p class="lead"><?= e($description) ?></p>
        <?php if (!empty($item['illustrated'])): ?><img class="article-photo" src="<?= $photo ?>" alt="<?= e($item['alt']) ?>"><?php endif ?>
        <?= paragraphs($item['body']) ?>
        <a class="btn" href="/contacts<?= $active==='/services'?'?service='.e($match[1]):'' ?>#request">Оставить заявку <?= icon('up') ?></a>
    </article>
<?php elseif ($path==='/contacts'): ?>
    <section class="wrap section split">
        <div>
            <h1>Контакты</h1>
            <p class="lead">Краснодар и пригород<br>По будням с 9:00 до 18:00</p>
            <p>Оставьте заявку через форму. Инженер ответит по электронной почте.</p>
            <?php if (filter_var(setting('CONTACT_EMAIL'),FILTER_VALIDATE_EMAIL)): ?>
                <a class="link" href="mailto:<?= e(setting('CONTACT_EMAIL')) ?>"><?= e(setting('CONTACT_EMAIL')) ?></a>
            <?php endif ?>
        </div>
        <form id="request" class="stack" action="/contacts" method="post">
            <h2>Оставить заявку</h2>
            <?= csrf() ?><input type="hidden" name="action" value="contact">
            <input name="website" type="hidden">
            <label>Ваше имя<input autocomplete="name" name="name" required maxlength="100" value="<?= e(field('name')) ?>"></label>
            <label>Электронная почта<input type="email" name="email" autocomplete="email" required maxlength="190" value="<?= e(field('email')) ?>"></label>
            <label>Чем помочь?<textarea name="message" rows="5" required maxlength="3000"><?= e(field('message') ?: (isset($services[field('service')])?'Интересует услуга «'.$services[field('service')]['title'].'». ':'')) ?></textarea></label>
            <button class="btn">Отправить заявку <?= icon() ?></button>
        </form>
    </section>
<?php elseif ($path==='/sitemap'): ?>
    <section class="wrap section"><h1>Карта сайта</h1>
    <?php foreach ($links as $url=>$name): ?><a class="map-row" href="<?= e($url) ?>"><?= e($name) ?> <?= icon('up') ?></a><?php endforeach ?>
    </section>
<?php else: require __DIR__.'/catalog.php'; endif ?>
</main>
<footer><div class="wrap between">
    <?php logo() ?>
    <a href="/sitemap">Карта сайта</a><a href="/admin">Вход для сотрудников</a>
    <span>© Порт, <?= date('Y') ?></span>
</div></footer>
</body></html>
