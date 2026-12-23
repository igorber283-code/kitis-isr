<?php
require __DIR__ . '/db.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fio       = trim($_POST['fio'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    $fio = preg_replace('/\s+/u', ' ', $fio);
    $email = mb_strtolower($email);

    if (!preg_match('/^[А-ЯЁа-яё-]+( [А-ЯЁа-яё-]+){1,2}$/u', $fio) || mb_strlen($fio) > 190) {
        $errors['fio'] = 'Укажи 2–3 слова кириллицей';
    }
    if (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/D', $phone)) {
        $errors['phone'] = 'Формат: +7(912)-345-67-89';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors['email'] = 'Неверный формат e-mail';
    }
    if (!preg_match('/^(?=.*\p{L})(?=.*\d).{8,}$/u', $password)) {
        $errors['password'] = 'Не меньше 8 символов, буквы и цифры';
    }
    if ($password2 !== $password) {
        $errors['password2'] = 'Пароли не совпадают';
    }

    if (!isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Этот e-mail уже зарегистрирован';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (fio, phone, email, password_hash) VALUES (?, ?, ?, ?)');
        $stmt->execute([$fio, $phone, $email, $hash]);
        header('Location: login.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Регистрация · КИТиС-ДЭ</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
<h1>Регистрация</h1>
<form method="post" novalidate>
  <label>ФИО <input name="fio" value="<?= e($_POST['fio'] ?? '') ?>"></label>
  <span class="err"><?= e($errors['fio'] ?? '') ?></span>

  <label>Телефон <input name="phone" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+7(___)___-__-__"></label>
  <span class="err"><?= e($errors['phone'] ?? '') ?></span>

  <label>E-mail <input name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
  <span class="err"><?= e($errors['email'] ?? '') ?></span>

  <label>Пароль <input name="password" type="password"></label>
  <span class="err"><?= e($errors['password'] ?? '') ?></span>

  <label>Повтори пароль <input name="password2" type="password"></label>
  <span class="err"><?= e($errors['password2'] ?? '') ?></span>

  <button>Зарегистрироваться</button>
</form>
<p><a href="login.php">Уже есть аккаунт? Войти</a></p>
</main>
<script>
/* Маска телефона при вводе (проверка всё равно повторяется на сервере). */
document.querySelector('[name="phone"]').addEventListener('input', function () {
  var d = this.value.replace(/\D/g, '').replace(/^[78]/, '').slice(0, 10);
  var result = d.length ? '+7(' + d.slice(0, 3) : '';
  if (d.length > 3) result += ')-' + d.slice(3, 6);
  if (d.length > 6) result += '-' + d.slice(6, 8);
  if (d.length > 8) result += '-' + d.slice(8);
  this.value = result;
});
</script>
</body>
</html>
