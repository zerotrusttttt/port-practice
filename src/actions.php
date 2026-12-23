<?php
function uploadedPicture(): ?string {
    $file = $_FILES['picture'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 4194304) {
        throw new DomainException('Выберите изображение до 4 МБ.');
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0]*$info[1] > 12000000 ||
        !in_array($info[2],[IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP],true)) {
        throw new DomainException('Нужен JPEG, PNG или WebP до 12 мегапикселей.');
    }
    $image = @imagecreatefromstring(file_get_contents($file['tmp_name']));
    if (!$image) throw new DomainException('Файл изображения повреждён.');
    if (imagesx($image)>1600) $image = imagescale($image,1600);
    ob_start();
    imagewebp($image,null,84);
    return ob_get_clean();
}

function saveStory(array $user): void {
    $title = requiredText('title',180);
    $summary = requiredText('summary',400);
    $body = requiredText('body',12000);
    $picture = uploadedPicture();
    $published = isset($_POST['published']) ? 1 : 0;
    $alt = field('alt');
    if (mb_strlen($alt)>160 || ($picture && !$alt)) throw new DomainException('Укажите описание фотографии.');
    $id = (int)field('id');
    if ($id) {
        $old = query('SELECT published,picture IS NOT NULL AS illustrated FROM news WHERE id=? FOR UPDATE',[$id])->fetch();
        if (!$old) throw new DomainException('Новость удалена.');
        $remove = isset($_POST['remove']) && !$picture;
        if ($old['illustrated'] && !$remove && !$alt) throw new DomainException('Укажите описание изображения.');
        $change = query('UPDATE news SET title=?,summary=?,body=?,alt=?,
            picture=IF(?,NULL,COALESCE(?,picture)),published_at=IF(published=0 AND ?=1,NOW(),published_at),
            published=?,version=version+1 WHERE id=? AND version=?',
            [$title,$summary,$body,$alt,(int)$remove,$picture,$published,$published,$id,(int)field('version')]);
        if (!$change->rowCount()) throw new DomainException('Запись уже изменена. Обновите страницу перед повторной правкой.');
    } else {
        $slug = routeSlug($title);
        if (query('SELECT id FROM news WHERE slug=?',[$slug])->fetch()) $slug .= '-'.bin2hex(random_bytes(4));
        query('INSERT INTO news(slug,title,summary,body,author,published,picture,alt) VALUES(?,?,?,?,?,?,?,?)',
            [$slug,$title,$summary,$body,$user['id'],$published,$picture,$alt]);
    }
}

function handlePost(string $path, ?array $user): void {
    if (!hash_equals($_SESSION['csrf'],field('token'))) throw new DomainException('Обновите страницу и повторите отправку.');
    $action = field('action');
    if ($path === '/contacts' && $action === 'contact') {
        limitRequests('form',8);
        $email = requiredText('email',190);
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || field('website')) {
            throw new DomainException('Проверьте адрес электронной почты.');
        }
        query('INSERT INTO feedback(name,email,message) VALUES (?,?,?)',
            [requiredText('name',100),$email,requiredText('message',3000)]);
        go('/contacts','Заявка №'.db()->lastInsertId().' принята. Ответ придёт на указанную почту.');
    }
    if ($path !== '/admin') go('/');
    if ($action === 'login') {
        limitRequests('login',12);
        $record = query('SELECT * FROM users WHERE email=? AND active=1',[field('email')])->fetch();
        if (!$record || !password_verify($_POST['password'] ?? '',$record['password_hash'])) {
            throw new DomainException('Проверьте почту и пароль.');
        }
        session_regenerate_id(true);
        $_SESSION = ['uid'=>$record['id'],'revision'=>$record['revision'],'seen'=>time()];
        go('/admin');
    }
    if (!$user) go('/admin');
    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        go('/admin');
    }
    $id = (int)field('id');
    $section = '';
    db()->beginTransaction();
    if ($action === 'save') {
        saveStory($user);
        $id = $id ?: (int)db()->lastInsertId();
    } elseif ($action === 'delete') {
        if (!query('DELETE FROM news WHERE id=? AND version=?',[$id,(int)field('version')])->rowCount()) {
            throw new DomainException('Публикация уже изменилась. Обновите список.');
        }
    } elseif ($user['role'] !== 'admin') {
        throw new DomainException('Нужны права администратора.');
    } elseif ($action === 'done') {
        query('UPDATE feedback SET done=NOT done WHERE id=?',[$id]);
        $section = '?tab=inbox';
    } elseif ($action === 'create') {
        $email = requiredText('email',190);
        $password = $_POST['password'] ?? '';
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<12 || strlen($password)>72) {
            throw new DomainException('Укажите корректную почту и пароль длиной от 12 до 72 байт.');
        }
        query("INSERT INTO users(email,password_hash,role) VALUES(?,?,'editor')",
            [$email,password_hash($password,PASSWORD_DEFAULT)]);
        $id = (int)db()->lastInsertId();
        $section = '?tab=users';
    } elseif (in_array($action,['role','block','remove'],true) && $id !== $user['id']) {
        $sql = match($action) {
            'role'=>"UPDATE users SET role=IF(role='admin','editor','admin'),revision=revision+1 WHERE id=?",
            'block'=>'UPDATE users SET active=NOT active,revision=revision+1 WHERE id=?',
            'remove'=>'DELETE FROM users WHERE id=?'
        };
        query($sql,[$id]);
        $section = '?tab=users';
    } else throw new DomainException('Операция недоступна.');
    query('INSERT INTO audit(actor,action) VALUES(?,?)',[$user['id'],$action.' #'.$id]);
    db()->commit();
    go('/admin'.$section,'Изменения сохранены.');
}
