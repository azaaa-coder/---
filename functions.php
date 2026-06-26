<?php
require_once 'config.php';

// Функция для безопасного запуска сессии
function startSessionIfNeeded() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Получить всех участников (кроме админов)
function getMembers() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM members WHERE role != 'admin' ORDER BY sort_order ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Получить все награды
function getAwards() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM awards ORDER BY sort_order ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Получить все конкурсы (только активные для сайта)
function getEvents() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM events WHERE is_active = 1 ORDER BY sort_order ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Получить все конкурсы (для админки)
function getAllEvents() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM events ORDER BY sort_order ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Получить ближайший конкурс (для таймера)
function getNextEvent() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM events WHERE is_active = 1 AND event_date >= CURDATE() ORDER BY event_date ASC, event_time ASC LIMIT 1");
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Получить событие по ID
function getEventById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Получить все фото галереи
function getGallery() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM gallery ORDER BY sort_order ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Добавить фото в галерею
function addGalleryItem($filename, $label, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO gallery (filename, label, sort_order) VALUES (?, ?, ?)");
    return $stmt->execute([$filename, $label, $sort_order]);
}

// Удалить фото из галереи
function deleteGalleryItem($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT filename FROM gallery WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($item) {
        if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $item['filename'])) {
            return false;
        }

        $filepath = 'uploads/' . $item['filename'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
        return $stmt->execute([$id]);
    }
    return false;
}

// Обновить сортировку фото
function updateGallerySort($id, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE gallery SET sort_order = ? WHERE id = ?");
    return $stmt->execute([$sort_order, $id]);
}

// Добавить участника
function addMember($name, $role, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO members (name, role, sort_order) VALUES (?, ?, ?)");
    return $stmt->execute([$name, $role, $sort_order]);
}

// Обновить участника
function updateMember($id, $name, $role, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE members SET name = ?, role = ?, sort_order = ? WHERE id = ? AND role != 'admin'");
    return $stmt->execute([$name, $role, $sort_order, $id]);
}

// Удалить участника
function deleteMember($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM members WHERE id = ? AND role != 'admin'");
    return $stmt->execute([$id]);
}

// Добавить награду
function addAward($title, $year, $video_url, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO awards (title, year, video_url, sort_order) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$title, $year, $video_url, $sort_order]);
}

// Обновить награду
function updateAward($id, $title, $year, $video_url, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE awards SET title = ?, year = ?, video_url = ?, sort_order = ? WHERE id = ?");
    return $stmt->execute([$title, $year, $video_url, $sort_order, $id]);
}

// Удалить награду
function deleteAward($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM awards WHERE id = ?");
    return $stmt->execute([$id]);
}

// Добавить конкурс (с временем)
function addEvent($title, $event_date, $event_time, $place, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO events (title, event_date, event_time, place, sort_order) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$title, $event_date, $event_time, $place, $sort_order]);
}

// Обновить конкурс (с временем)
function updateEvent($id, $title, $event_date, $event_time, $place, $is_active, $sort_order) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE events SET title = ?, event_date = ?, event_time = ?, place = ?, is_active = ?, sort_order = ? WHERE id = ?");
    return $stmt->execute([$title, $event_date, $event_time, $place, $is_active, $sort_order, $id]);
}

// Удалить конкурс
function deleteEvent($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    return $stmt->execute([$id]);
}

// ===== ФУНКЦИИ ДЛЯ БРОНИРОВАНИЯ =====

// Получить все заявки
function getBookings() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT b.*, e.title as event_title, e.event_date, e.event_time
        FROM bookings b
        LEFT JOIN events e ON b.event_id = e.id
        ORDER BY b.created_at DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Добавить заявку (с IP)
function addBooking($event_id, $name, $phone, $seats, $ip) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO bookings (event_id, name, phone, seats, ip, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    return $stmt->execute([$event_id, $name, $phone, $seats, $ip]);
}

// Обновить статус заявки
function updateBookingStatus($id, $status) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    return $stmt->execute([$status, $id]);
}

// Удалить заявку
function deleteBooking($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    return $stmt->execute([$id]);
}

// Проверка флуда
function checkFlood($phone, $ip, $maxAttempts = 5, $timeWindow = 3600) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM bookings
        WHERE created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        AND (phone = ? OR ip = ?)
    ");
    $stmt->execute([$timeWindow, $phone, $ip]);
    $count = $stmt->fetchColumn();
    return $count >= $maxAttempts;
}

// Валидация телефона
function validatePhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    $digits = preg_replace('/[^0-9]/', '', $phone);
    return strlen($digits) >= 7 && strlen($digits) <= 15;
}

// Проверка админа
function isAdmin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// CSRF-токен для форм
function csrf_field() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}
?>
