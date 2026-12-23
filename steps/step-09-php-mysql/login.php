<?php
require __DIR__ . '/db.php';
require __DIR__ . '/lib.php';
if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([mb_strtolower($email)]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true); // новый номер сессии после входа
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['fio']     = $user['fio'];
        header('Location: index.php');
        exit;
    }
    $error = 'Неверный e-mail или пароль';
}

pageStart('Вход', 'Вход');
echo '<form method="post" novalidate>';
field('E-mail', 'email', 'email', $_POST['email'] ?? '');
field('Пароль', 'password', 'password');
echo '<button>Войти</button><p class="err">' . e($error) . '</p></form>';
echo '<p><a href="register.php">Нет аккаунта? Зарегистрироваться</a></p>';
pageEnd();
