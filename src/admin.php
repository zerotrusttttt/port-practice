<?php
function commandForm(string $action, array $row, string $label, bool $confirm=false): void { ?>
<form method="post" action="/admin" <?= $confirm?'data-confirm':'' ?>>
    <?= csrf() ?>
    <input type="hidden" name="action" value="<?= $action ?>">
    <input type="hidden" name="id" value="<?= $row['id'] ?>">
    <input type="hidden" name="version" value="<?= $row['version'] ?? 0 ?>">
    <button class="link"><?= e($label) ?></button>
</form>
<?php }
$admin = ($user['role'] ?? '') === 'admin';
$tab = field('tab');
?>
<section class="wrap section">
<?php if (!$user): ?>
    <h1>Вход в редакцию</h1>
    <form class="stack narrow" method="post" action="/admin">
        <?= csrf() ?><input type="hidden" name="action" value="login">
        <label>Электронная почта<input type="email" name="email" autocomplete="username" required></label>
        <label>Пароль<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="btn">Войти <?= icon() ?></button>
    </form>
<?php else: ?>
    <div class="between"><h1>Редакция</h1><?= commandForm('logout',$user,'Выйти') ?></div>
    <nav class="tabs">
        <a href="/admin">Новости</a>
        <?php if ($admin): ?>
        <a href="/admin?tab=inbox">Заявки</a><a href="/admin?tab=users">Сотрудники</a>
        <a href="/admin?tab=log">Журнал</a>
        <?php endif ?>
    </nav>
    <?php if ($tab === 'edit'):
        $item = query('SELECT id,title,summary,body,published,alt,version,picture IS NOT NULL AS illustrated FROM news WHERE id=?',[(int)field('id')])->fetch();
        $values = $error ? $_POST : ($item ?: []); ?>
        <h2><?= $item?'Редактирование':'Новая публикация' ?></h2>
        <form class="stack" action="/admin?tab=edit&amp;id=<?= $item['id'] ?? 0 ?>" method="post" enctype="multipart/form-data">
            <?= csrf() ?><input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= $item['id'] ?? 0 ?>">
            <input type="hidden" name="version" value="<?= (int)($values['version'] ?? 0) ?>">
            <label>Заголовок<input name="title" value="<?= e($values['title'] ?? '') ?>" required maxlength="180"></label>
            <label>Анонс<textarea name="summary" rows="3" maxlength="400" required><?= e($values['summary'] ?? '') ?></textarea></label>
            <label>Текст публикации<textarea name="body" rows="10" maxlength="12000" required><?= e($values['body'] ?? '') ?></textarea></label>
            <?php if ($item && $item['illustrated']): ?>
                <img class="thumb" src="/picture/<?= $item['id'] ?>" alt="<?= e($item['alt']) ?>">
                <label><input type="checkbox" name="remove"> Удалить фото</label>
            <?php endif ?>
            <label>Фото до 4 МБ<input type="file" name="picture" accept="image/png,image/jpeg,image/webp"></label>
            <label>Описание фото<input name="alt" maxlength="160" value="<?= e($values['alt'] ?? '') ?>"></label>
            <label><input type="checkbox" name="published" <?= !empty($values['published'])?'checked':'' ?>> Опубликовать на сайте</label>
            <button class="btn">Сохранить</button>
        </form>
    <?php elseif ($admin && $tab === 'inbox'): ?>
        <h2>Заявки</h2>
        <?php $inbox=query('SELECT * FROM feedback ORDER BY done,id DESC')->fetchAll();
        if (!$inbox) echo '<p>Заявок пока нет.</p>';
        foreach ($inbox as $row): ?>
        <article class="record">
            <small>№<?= $row['id'] ?> · <?= $row['created'] ?> · <?= $row['done']?'Обработано':'Новая' ?></small>
            <h3><?= e($row['name']) ?></h3>
            <a class="link" href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a>
            <?= paragraphs($row['message']) ?>
            <?= commandForm('done',$row,$row['done']?'Вернуть в работу':'Отметить обработанной') ?>
        </article>
        <?php endforeach ?>
    <?php elseif ($admin && $tab === 'users'): ?>
        <h2>Сотрудники</h2>
        <form class="stack" method="post">
            <?= csrf() ?><input type="hidden" name="action" value="create">
            <label>Почта редактора<input name="email" type="email" required></label>
            <label>Пароль от 12 символов<input name="password" type="password" minlength="12" autocomplete="new-password" required></label>
            <button class="btn">Добавить редактора</button>
        </form>
        <?php foreach (query('SELECT id,email,role,active FROM users ORDER BY id') as $row): ?>
        <div class="record">
            <h3><?= e($row['email']) ?></h3>
            <p><?= $row['role']==='admin'?'Администратор':'Редактор' ?> <?= $row['active']?'':'· Доступ закрыт' ?></p>
            <?php if ($row['id']!==$user['id']): ?>
            <div class="tools">
                <?= commandForm('role',$row,$row['role']==='admin'?'Назначить редактором':'Назначить администратором',true) ?>
                <?= commandForm('block',$row,$row['active']?'Заблокировать':'Восстановить') ?>
                <?= commandForm('remove',$row,'Удалить',true) ?>
            </div><?php endif ?>
        </div><?php endforeach ?>
    <?php elseif ($admin && $tab === 'log'): ?>
        <h2>Последние действия</h2>
        <?php foreach(query('SELECT * FROM audit ORDER BY id DESC LIMIT 100') as $entry): ?>
            <p class="record"><?= $entry['created'] ?> · Сотрудник №<?= $entry['actor'] ?> · <?= e($entry['action']) ?></p>
        <?php endforeach ?>
    <?php else: ?>
        <a class="btn" href="/admin?tab=edit">Добавить новость <?= icon('plus') ?></a>
        <?php foreach(query('SELECT id,title,published,version FROM news ORDER BY id DESC') as $row): ?>
        <div class="record between">
            <div><small><?= $row['published']?'Опубликовано':'Черновик' ?></small><h3><?= e($row['title']) ?></h3></div>
            <div class="tools"><a class="link" href="/admin?tab=edit&amp;id=<?= $row['id'] ?>">Изменить</a>
                <?= commandForm('delete',$row,'Удалить',true) ?></div>
        </div>
        <?php endforeach ?>
    <?php endif ?>
<?php endif ?>
</section>
