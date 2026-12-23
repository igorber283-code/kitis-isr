<?php
require __DIR__ . '/db.php';
require __DIR__ . '/lib.php';
requireLogin(); // без входа страница закрыта

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room    = $_POST['room'] ?? '';
    $date    = $_POST['date'] ?? '';
    $pair    = (int)($_POST['pair'] ?? 0);
    $purpose = trim($_POST['purpose'] ?? '');
    $errors  = bookingErrors($room, $date, $pair, $purpose);

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO bookings (user_id, room, date, pair, purpose) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$_SESSION['user_id'], $room, $date, $pair, $purpose]);
        header('Location: index.php'); // чтобы F5 не создал вторую заявку
        exit;
    }
}

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

pageStart('Мои заявки', 'Бронирование аудитории');
echo '<p>Привет, ' . e($_SESSION['fio'] ?? '') . '! ';
if (($_SESSION['role'] ?? '') === 'admin') echo '<a href="admin.php">Админка</a> · ';
echo '<a href="logout.php">Выйти</a></p>';

echo '<h2>Новая заявка</h2><form method="post" novalidate>';
selectField('Аудитория', 'room', ROOMS);
field('Дата', 'date', 'date');
selectField('Пара', 'pair', range(1, 6));
field('Цель', 'purpose', 'text', '', 'placeholder="Например: репетиция защиты проекта"');
echo '<button>Отправить заявку</button><p class="err">' . e(implode(' · ', $errors)) . '</p></form>';

echo '<h2>Мои заявки</h2>';
if (!$bookings) echo '<p>Заявок пока нет</p>';
table(['Аудитория', 'Дата', 'Пара', 'Цель', 'Статус', 'Причина'], array_map(fn($b) => [
    e($b['room']), e($b['date']), e($b['pair']), e($b['purpose']),
    e(STATUS_RU[$b['status']] ?? $b['status']), e($b['reason'] ?? ''),
], $bookings));
pageEnd();
