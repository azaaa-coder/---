<?php
require_once 'functions.php';

// Запускаем сессию для CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Настройки
$admin_email = 'your-email@example.com'; // СМЕНИТЕ НА СВОЙ EMAIL!

// ===== ПРОВЕРКА CSRF =====
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header('Location: index.php?booking=error&message=' . urlencode('Ошибка безопасности. Попробуйте обновить страницу.'));
    exit;
}

// ===== ПРОВЕРКА КАПЧИ =====
$captcha = trim($_POST['captcha'] ?? '');
$captcha_result = (int)($_POST['captcha_result'] ?? 0);

if ($captcha == '') {
    header('Location: index.php?booking=error&message=' . urlencode('Введите ответ на проверочный вопрос'));
    exit;
}

if ((int)$captcha !== $captcha_result) {
    header('Location: index.php?booking=error&message=' . urlencode('Неверный ответ на проверочный вопрос. Попробуйте ещё раз!'));
    exit;
}

// ===== ОБРАБОТКА ЗАЯВКИ =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = $_POST['event_id'] ?? 0;
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $seats = (int)($_POST['seats'] ?? 1);
    $ip = $_SERVER['REMOTE_ADDR'];

    // ===== ВАЛИДАЦИЯ ПОЛЕЙ =====
    $errors = [];

    if (empty($event_id)) $errors[] = 'Выберите конкурс';
    if (empty($name)) $errors[] = 'Введите ваше имя';
    if (empty($phone)) $errors[] = 'Введите номер телефона';
    if (strlen($name) < 2) $errors[] = 'Имя должно содержать минимум 2 символа';
    if ($seats < 1 || $seats > 20) $errors[] = 'Количество мест от 1 до 20';

    // Проверка телефона
    if (!validatePhone($phone)) {
        $errors[] = 'Введите корректный номер телефона (минимум 7 цифр)';
    }

    // Проверка флуда
    if (checkFlood($phone, $ip)) {
        $errors[] = 'Слишком много заявок за последний час. Попробуйте позже.';
    }

    // ===== ЕСЛИ ОШИБОК НЕТ =====
    if (empty($errors)) {
        // Очищаем телефон
        $phone_clean = preg_replace('/[^0-9+]/', '', $phone);

        $result = addBooking($event_id, $name, $phone_clean, $seats, $ip);

        if ($result) {
            // Отправляем email админу
            $event = getEventById($event_id);
            $subject = 'Новая заявка на бронирование!';
            $message = "
                <html>
                <head><meta charset='utf-8'></head>
                <body style='font-family: Arial, sans-serif;'>
                    <h2 style='color: #f59e0b;'>📝 Новая заявка на бронирование</h2>
                    <table style='border-collapse: collapse; width: 100%; max-width: 500px;'>
                        <tr><td style='padding: 8px;'><strong>Конкурс:</strong></td><td style='padding: 8px;'>{$event['title']}</td></tr>
                        <tr><td style='padding: 8px;'><strong>Дата:</strong></td><td style='padding: 8px;'>" . date('d.m.Y H:i', strtotime($event['event_date'] . ' ' . $event['event_time'])) . "</td></tr>
                        <tr><td style='padding: 8px;'><strong>Имя:</strong></td><td style='padding: 8px;'>$name</td></tr>
                        <tr><td style='padding: 8px;'><strong>Телефон:</strong></td><td style='padding: 8px;'>$phone</td></tr>
                        <tr><td style='padding: 8px;'><strong>Мест:</strong></td><td style='padding: 8px;'>$seats</td></tr>
                        <tr><td style='padding: 8px;'><strong>IP:</strong></td><td style='padding: 8px;'>$ip</td></tr>
                    </table>
                    <p style='margin-top: 20px;'>
                        <a href='http://kvn-site/admin.php?tab=bookings' style='background: #f59e0b; color: #0f172a; padding: 10px 20px; text-decoration: none; border-radius: 30px; font-weight: bold;'>
                            📋 Перейти к заявкам
                        </a>
                    </p>
                </body>
                </html>
            ";

            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=utf-8\r\n";
            $headers .= "From: КВН Смехачи из Килинчи <noreply@kvn-site.ru>\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();

            @mail($admin_email, $subject, $message, $headers);

            header('Location: index.php?booking=success');
            exit;
        } else {
            header('Location: index.php?booking=error&message=' . urlencode('Ошибка сохранения заявки. Попробуйте позже.'));
            exit;
        }
    } else {
        header('Location: index.php?booking=error&message=' . urlencode(implode('; ', $errors)));
        exit;
    }
}
?>
