<?php
require __DIR__ . '/db.php';
requireAdmin(); // готово: только роль admin

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
    $stmt->execute([$id]);
    $booking = $stmt->fetch();

    if (!$booking || $booking['status'] !== 'new') {
        $msg = 'Эту заявку уже нельзя изменить';
    } elseif (!in_array($status, ['approved', 'rejected'], true)) {
        $msg = 'Неизвестный статус';
    } elseif ($status === 'rejected' && ($reason === '' || mb_strlen($reason) > 255)) {
        $msg = 'Укажи причину отказа (до 255 символов)';
    } else {
        if ($status === 'approved') {
            $stmt = $pdo->prepare("SELECT id FROM bookings
                WHERE room = ? AND date = ? AND pair = ? AND status = 'approved' AND id <> ?");
            $stmt->execute([$booking['room'], $booking['date'], $booking['pair'], $id]);
            if ($stmt->fetch()) {
                $msg = $booking['room'] . ' уже занята на ' . date('d.m', strtotime($booking['date']))
                    . ', ' . $booking['pair'] . ' пара';
            }
        }
        if ($msg === '') {
            $stmt = $pdo->prepare("UPDATE bookings SET status = ?, reason = ? WHERE id = ? AND status = 'new'");
            $stmt->execute([$status, $status === 'rejected' ? $reason : null, $id]);
            header('Location: admin.php');
            exit;
        }
    }
}

$bookings = $pdo->query('SELECT b.*, u.fio, u.email FROM bookings b
    JOIN users u ON u.id = b.user_id ORDER BY b.created_at DESC, b.id DESC')->fetchAll();

$STATUS_RU = ['new' => 'новая', 'approved' => 'подтверждена', 'rejected' => 'отклонена'];
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Админка · КИТиС-ДЭ</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
<h1>Все заявки</h1>
<p><a href="index.php">Мои заявки</a> · <a href="logout.php">Выйти</a></p>
<p class="err"><?= e($msg) ?></p>

<table>
  <thead><tr><th>Автор</th><th>Аудитория</th><th>Дата</th><th>Пара</th><th>Цель</th><th>Статус</th><th>Действия</th></tr></thead>
  <tbody>
  <?php foreach ($bookings as $b): ?>
    <tr>
      <td><?= e($b['fio'] ?? '') ?><br><small><?= e($b['email'] ?? '') ?></small></td>
      <td><?= e($b['room']) ?></td>
      <td><?= e($b['date']) ?></td>
      <td><?= e($b['pair']) ?></td>
      <td><?= e($b['purpose']) ?></td>
      <td><?= e($STATUS_RU[$b['status']] ?? $b['status']) ?><?= $b['reason'] ? '<br><small>' . e($b['reason']) . '</small>' : '' ?></td>
      <td>
        <?php if ($b['status'] === 'new'): ?>
          <form method="post">
            <input type="hidden" name="id" value="<?= e($b['id']) ?>">
            <input type="hidden" name="status" value="approved">
            <button>Подтвердить</button>
          </form>
          <form method="post">
            <input type="hidden" name="id" value="<?= e($b['id']) ?>">
            <input type="hidden" name="status" value="rejected">
            <input name="reason" placeholder="Причина отказа" maxlength="255" required>
            <button>Отклонить</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</main>
</body>
</html>
