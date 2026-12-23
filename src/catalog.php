<?php if ($path==='/'): ?>
<section class="wrap hero">
    <div>
        <h1>ИТ-поддержка<br>для бизнеса</h1>
        <p>Обслуживаем компьютеры, серверы и&nbsp;сети. Помогаем сотрудникам в&nbsp;офисе и&nbsp;удалённо.</p>
        <div class="tools">
            <a class="btn" href="/contacts#request">Оставить заявку <?= icon('up') ?></a>
            <a class="secondary" href="#services">Наши услуги <?= icon('down') ?></a>
        </div>
    </div>
    <img src="/assets/rack-1440.webp" srcset="/assets/rack-768.webp 768w, /assets/rack-1440.webp 1440w" sizes="(max-width: 840px) 94vw, 48vw" fetchpriority="high" width="1440" height="960" alt="Серверная стойка с тремя модулями и синими сетевыми кабелями">
</section>
<?php endif ?>
<?php if ($path!=='/news'): ?>
<section class="band" id="services">
    <div class="wrap section">
        <div class="between">
        <?php if ($path==='/'): ?><h2>Услуги</h2><a class="link" href="/services">Все услуги <?= icon() ?></a>
        <?php else: ?><h1>Услуги</h1><?php endif ?>
        </div>
        <?php foreach ($services as $slug=>$service): ?>
        <details class="service" name="services">
            <summary><?= icon($slug) ?><span><?= e($service['title']) ?></span><span class="summary"><?= e($service['summary']) ?></span><?= icon('plus') ?></summary>
            <div class="description"><?= paragraphs($service['body']) ?><div class="tools">
                <a class="link" href="/services/<?= $slug ?>">Подробнее <?= icon() ?></a>
                <a class="link" href="/contacts?service=<?= $slug ?>#request">Оставить заявку <?= icon('up') ?></a>
            </div></div>
        </details>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>
<?php if ($path!=='/services'): ?>
<section class="wrap section">
<?php if ($path==='/'): $stories=array_slice(feed(3),0,3); ?>
    <div class="between"><h2>Новости</h2><a class="link" href="/news">Все новости <?= icon() ?></a></div>
<?php else: ?>
    <h1>Новости</h1>
    <form class="filters" action="/news" method="get">
        <input aria-label="Поиск по новостям" placeholder="Поиск по новостям" type="search" name="q" maxlength="100" value="<?= e($search) ?>">
        <input type="month" name="month" aria-label="Месяц публикации" value="<?= e($month) ?>">
        <button class="btn dark">Найти</button>
    </form>
<?php endif ?>
<div id="feed" aria-live="polite">
<?php if (!$stories): ?><p>Новостей не найдено. <a class="link" href="/news">Сбросить фильтры</a></p><?php endif ?>
<?php foreach ($stories as $story): ?>
    <a class="story" href="/news/<?= $story['slug'] ?>">
        <small><?= renderDate($story['published_at']) ?></small>
        <div><h3><?= e($story['title']) ?></h3><p><?= e($story['summary']) ?></p></div>
        <?php if ($story['illustrated']): ?><img class="thumb" src="/picture/<?= $story['id'] ?>" loading="lazy" alt="<?= e($story['alt']) ?>"><?php endif ?>
        <?= icon('up') ?>
    </a>
<?php endforeach ?>
</div>
<?php if ($path==='/news'): ?>
    <a id="more" class="link" <?= $more?'':'hidden' ?> data-page="<?= $page ?>" href="/news?<?= e(http_build_query(['q'=>$search,'month'=>$month,'page'=>$page+1])) ?>">Показать ещё <?= icon('down') ?></a>
    <p id="status" role="status"></p>
<?php endif ?>
</section>
<?php endif ?>
