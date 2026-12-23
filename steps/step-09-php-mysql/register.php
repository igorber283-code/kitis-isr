<?php
require __DIR__ . '/db.php';
require __DIR__ . '/lib.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = [
        'fio'      => preg_replace('/\s+/u', ' ', trim($_POST['fio'] ?? '')),
        'phone'    => trim($_POST['phone'] ?? ''),
        'email'    => mb_strtolower(trim($_POST['email'] ?? '')),
        'password' => $_POST['password'] ?? '',
    ];
    $errors = registrationErrors($pdo, $user, $_POST['password2'] ?? '');

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO users (fio, phone, email, password_hash) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['fio'], $user['phone'], $user['email'], password_hash($user['password'], PASSWORD_DEFAULT)]);
        header('Location: login.php');
        exit;
    }
}

pageStart('Регистрация', 'Регистрация');
echo '<form method="post" novalidate>';
$fields = [
    ['ФИО', 'fio', 'text', ''],
    ['Телефон', 'phone', 'text', 'placeholder="+7(___)___-__-__"'],
    ['E-mail', 'email', 'email', ''],
    ['Пароль', 'password', 'password', ''],
    ['Повтори пароль', 'password2', 'password', ''],
];
foreach ($fields as [$label, $name, $type, $extra]) {
    field($label, $name, $type, $type === 'password' ? '' : ($_POST[$name] ?? ''), $extra);
    errorLine($errors[$name] ?? '');
}
echo '<button>Зарегистрироваться</button></form>';
echo '<p><a href="login.php">Уже есть аккаунт? Войти</a></p>';

$mask = <<<'JS'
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
JS;
pageEnd($mask);
