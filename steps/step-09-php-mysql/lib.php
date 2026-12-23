<?php
/* Общие функции шага 9: разметка страниц и проверки данных. Подключать после db.php. */

const ROOMS = ['104', '105', '201', '403', '109м'];
const STATUS_RU = ['new' => 'новая', 'approved' => 'подтверждена', 'rejected' => 'отклонена'];

/* ---------- разметка ---------- */

function pageStart(string $title, string $heading): void {
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' · КИТиС-ДЭ</title><link rel="stylesheet" href="style.css"></head>'
        . '<body><main><h1>' . e($heading) . '</h1>';
}

function pageEnd(string $script = ''): void {
    echo '</main>' . $script . '</body></html>';
}

/* Поле формы с подписью. $extra — только постоянные атрибуты из кода, не данные пользователя. */
function field(string $label, string $name, string $type = 'text', string $value = '', string $extra = ''): void {
    echo '<label>' . e($label) . ' <input name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '" ' . $extra . '></label>';
}

function errorLine(string $text): void {
    echo '<span class="err">' . e($text) . '</span>';
}

function selectField(string $label, string $name, array $options): void {
    echo '<label>' . e($label) . ' <select name="' . e($name) . '">';
    foreach ($options as $option) {
        echo '<option value="' . e($option) . '">' . e($option) . '</option>';
    }
    echo '</select></label>';
}

/* Таблица: ячейки строк уже должны быть готовым безопасным HTML. */
function table(array $head, array $rows): void {
    echo '<table><thead><tr>';
    foreach ($head as $title) {
        echo '<th>' . e($title) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $cells) {
        echo '<tr><td>' . implode('</td><td>', $cells) . '</td></tr>';
    }
    echo '</tbody></table>';
}

/* Кнопки «Подтвердить» и «Отклонить» для новой заявки. */
function decisionForms(array $booking): string {
    if ($booking['status'] !== 'new') {
        return '';
    }
    $id = '<input type="hidden" name="id" value="' . e($booking['id']) . '">';
    return '<form method="post">' . $id . '<input type="hidden" name="status" value="approved"><button>Подтвердить</button></form>'
        . '<form method="post">' . $id . '<input type="hidden" name="status" value="rejected">'
        . '<input name="reason" placeholder="Причина отказа" maxlength="255" required><button>Отклонить</button></form>';
}

/* ---------- проверки ---------- */

function registrationErrors(PDO $pdo, array $user, string $password2): array {
    $errors = [];
    if (!preg_match('/^[А-ЯЁа-яё-]+( [А-ЯЁа-яё-]+){1,2}$/u', $user['fio']) || mb_strlen($user['fio']) > 190) {
        $errors['fio'] = 'Укажи 2–3 слова кириллицей';
    }
    if (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/D', $user['phone'])) {
        $errors['phone'] = 'Формат: +7(912)-345-67-89';
    }
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL) || strlen($user['email']) > 190) {
        $errors['email'] = 'Неверный формат e-mail';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$user['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Этот e-mail уже зарегистрирован';
        }
    }
    if (!preg_match('/^(?=.*\p{L})(?=.*\d).{8,}$/u', $user['password'])) {
        $errors['password'] = 'Не меньше 8 символов, буквы и цифры';
    }
    if ($password2 !== $user['password']) {
        $errors['password2'] = 'Пароли не совпадают';
    }
    return $errors;
}

function bookingErrors(string $room, string $date, int $pair, string $purpose): array {
    $errors = [];
    $day = DateTime::createFromFormat('!Y-m-d', $date);
    $today = (new DateTime('now', new DateTimeZone('Europe/Kaliningrad')))->format('Y-m-d');

    if (!in_array($room, ROOMS, true)) $errors[] = 'Выбери аудиторию из списка';
    if (!$day || $day->format('Y-m-d') !== $date) $errors[] = 'Укажи дату';
    elseif ($date < $today) $errors[] = 'Дата не может быть в прошлом';
    if ($pair < 1 || $pair > 6) $errors[] = 'Пара от 1 до 6';
    if ($purpose === '' || mb_strlen($purpose) > 255) $errors[] = 'Напиши цель (до 255 символов)';
    return $errors;
}

/* Меняет статус заявки. Возвращает текст ошибки или пустую строку. */
function decideBooking(PDO $pdo, int $id, string $status, string $reason): string {
    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
    $stmt->execute([$id]);
    $booking = $stmt->fetch();

    if (!$booking || $booking['status'] !== 'new') return 'Эту заявку уже нельзя изменить';
    if (!in_array($status, ['approved', 'rejected'], true)) return 'Неизвестный статус';
    if ($status === 'rejected' && ($reason === '' || mb_strlen($reason) > 255)) return 'Укажи причину отказа (до 255 символов)';

    if ($status === 'approved') {
        $stmt = $pdo->prepare("SELECT id FROM bookings
            WHERE room = ? AND date = ? AND pair = ? AND status = 'approved' AND id <> ?");
        $stmt->execute([$booking['room'], $booking['date'], $booking['pair'], $id]);
        if ($stmt->fetch()) {
            return $booking['room'] . ' уже занята на ' . date('d.m', strtotime($booking['date'])) . ', ' . $booking['pair'] . ' пара';
        }
    }

    $stmt = $pdo->prepare("UPDATE bookings SET status = ?, reason = ? WHERE id = ? AND status = 'new'");
    $stmt->execute([$status, $status === 'rejected' ? $reason : null, $id]);
    return '';
}
