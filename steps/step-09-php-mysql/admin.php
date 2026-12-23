<?php
require __DIR__ . '/db.php';
require __DIR__ . '/lib.php';
requireAdmin(); // только роль admin

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = decideBooking($pdo, (int)($_POST['id'] ?? 0), $_POST['status'] ?? '', trim($_POST['reason'] ?? ''));
    if ($msg === '') {
        header('Location: admin.php');
        exit;
    }
}

$bookings = $pdo->query('SELECT b.*, u.fio, u.email FROM bookings b
    JOIN users u ON u.id = b.user_id ORDER BY b.created_at DESC, b.id DESC')->fetchAll();

pageStart('Админка', 'Все заявки');
echo '<p><a href="index.php">Мои заявки</a> · <a href="logout.php">Выйти</a></p>';
echo '<p class="err">' . e($msg) . '</p>';
table(['Автор', 'Аудитория', 'Дата', 'Пара', 'Цель', 'Статус', 'Действия'], array_map(fn($b) => [
    e($b['fio'] ?? '') . '<br><small>' . e($b['email'] ?? '') . '</small>',
    e($b['room']), e($b['date']), e($b['pair']), e($b['purpose']),
    e(STATUS_RU[$b['status']] ?? $b['status']) . ($b['reason'] ? '<br><small>' . e($b['reason']) . '</small>' : ''),
    decisionForms($b),
], $bookings));
pageEnd();
