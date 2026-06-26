<?php
// ===== САМОЕ ПЕРВОЕ =====
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_only_cookies', 1);

// ===== ПОТОМ ВСЁ ОСТАЛЬНОЕ =====
require_once 'functions.php';
session_start();

// ===== CSRF ТОКЕН =====
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ===== ЗАЩИТА ОТ БРУТФОРСА =====
$max_attempts = 5;
$lockout_time = 900;

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

// Проверка блокировки
if ($_SESSION['login_attempts'] >= $max_attempts) {
    $time_left = $lockout_time - (time() - $_SESSION['last_attempt_time']);
    if ($time_left > 0) {
        die("❌ Слишком много попыток. Подождите " . ceil($time_left/60) . " минут.");
    } else {
        $_SESSION['login_attempts'] = 0;
    }
}

// ===== ПРОВЕРКА ПАРОЛЯ =====
if (isset($_POST['password'])) {
    if ($_POST['password'] === $admin_password) {
        $_SESSION['login_attempts'] = 0;
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $_SESSION['login_attempts']++;
        $_SESSION['last_attempt_time'] = time();
        $remaining = $max_attempts - $_SESSION['login_attempts'];
        die("❌ Неверный пароль! Осталось попыток: $remaining");
    }
}

// Выход
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ===== ПРОВЕРКА АДМИНА =====
if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

// ===== ПРОВЕРКА CSRF ДЛЯ ВСЕХ POST-ЗАПРОСОВ =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('❌ Ошибка безопасности! CSRF-атака обнаружена.');
    }
}

// ===== ОБРАБОТКА ДЕЙСТВИЙ =====

// Добавление участника
if (isset($_POST['add_member'])) {
    addMember($_POST['name'], $_POST['role'], $_POST['sort_order']);
    header('Location: admin.php?tab=members');
    exit;
}

// Обновление участника
if (isset($_POST['update_member'])) {
    updateMember($_POST['id'], $_POST['name'], $_POST['role'], $_POST['sort_order']);
    header('Location: admin.php?tab=members');
    exit;
}

// Удаление участника
if (isset($_GET['delete_member'])) {
    deleteMember($_GET['delete_member']);
    header('Location: admin.php?tab=members');
    exit;
}

// Добавление награды
if (isset($_POST['add_award'])) {
    addAward($_POST['title'], $_POST['year'], $_POST['video_url'], $_POST['sort_order']);
    header('Location: admin.php?tab=awards');
    exit;
}

// Обновление награды
if (isset($_POST['update_award'])) {
    updateAward($_POST['id'], $_POST['title'], $_POST['year'], $_POST['video_url'], $_POST['sort_order']);
    header('Location: admin.php?tab=awards');
    exit;
}

// Удаление награды
if (isset($_GET['delete_award'])) {
    deleteAward($_GET['delete_award']);
    header('Location: admin.php?tab=awards');
    exit;
}

// Добавление конкурса
if (isset($_POST['add_event'])) {
    addEvent($_POST['title'], $_POST['event_date'], $_POST['event_time'], $_POST['place'], $_POST['sort_order']);
    header('Location: admin.php?tab=events');
    exit;
}

// Обновление конкурса
if (isset($_POST['update_event'])) {
    updateEvent($_POST['id'], $_POST['title'], $_POST['event_date'], $_POST['event_time'], $_POST['place'], $_POST['is_active'], $_POST['sort_order']);
    header('Location: admin.php?tab=events');
    exit;
}

// Удаление конкурса
if (isset($_GET['delete_event'])) {
    deleteEvent($_GET['delete_event']);
    header('Location: admin.php?tab=events');
    exit;
}

// Добавление фото
if (isset($_POST['add_photo'])) {
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['photo']['tmp_name']);
        finfo_close($finfo);

        $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime, $allowed_mimes)) {
            die('❌ Разрешены только изображения!');
        }

        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            die('❌ Недопустимое расширение файла!');
        }

        if (preg_match('/\.[a-zA-Z0-9]+\.php$/i', $_FILES['photo']['name'])) {
            die('❌ Подозрительное имя файла!');
        }

        if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
            die('❌ Файл слишком большой! Максимум 5MB');
        }

        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $filename = uniqid() . '.' . $ext;
        $filepath = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['photo']['tmp_name'], $filepath)) {
            addGalleryItem($filename, $_POST['label'], $_POST['sort_order']);
        }
    }
    header('Location: admin.php?tab=gallery');
    exit;
}

// Удаление фото
if (isset($_GET['delete_photo'])) {
    deleteGalleryItem($_GET['delete_photo']);
    header('Location: admin.php?tab=gallery');
    exit;
}

// Обновление сортировки фото
if (isset($_POST['update_gallery_sort'])) {
    foreach ($_POST['sort_order'] as $id => $order) {
        updateGallerySort($id, $order);
    }
    header('Location: admin.php?tab=gallery');
    exit;
}

// Обновление статуса заявки
if (isset($_POST['update_booking_status'])) {
    updateBookingStatus($_POST['id'], $_POST['status']);
    header('Location: admin.php?tab=bookings');
    exit;
}

// Удаление заявки
if (isset($_GET['delete_booking'])) {
    deleteBooking($_GET['delete_booking']);
    header('Location: admin.php?tab=bookings');
    exit;
}

// Получаем данные
$members = getMembers();
$awards = getAwards();
$events = getAllEvents();
$gallery = getGallery();
$bookings = getBookings();

// Текущая вкладка
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'members';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - Смехачи из Килинчи</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-wrapper {
            background: white;
            border-radius: 30px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.03);
        }

        .admin-tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
        }

        .admin-tabs a {
            padding: 10px 24px;
            border-radius: 60px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            color: #64748b;
            transition: all 0.3s;
            background: transparent;
        }

        .admin-tabs a:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .admin-tabs a.active {
            background: #0f172a;
            color: white;
        }

        .admin-tabs a .badge {
            background: rgba(255,255,255,0.2);
            padding: 0 10px;
            border-radius: 30px;
            font-size: 0.8rem;
        }

        .admin-tabs a.active .badge {
            background: rgba(255,255,255,0.2);
        }

        .admin-table-wrap {
            overflow-x: auto;
            margin: 15px 0;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.95rem;
        }

        .admin-table th {
            background: #f8fafc;
            color: #0f172a;
            font-weight: 700;
            padding: 14px 16px;
            text-align: left;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
        }

        .admin-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        .admin-table tr:hover td {
            background: #fafbfc;
        }

        .admin-table .col-id {
            width: 50px;
            color: #94a3b8;
            font-weight: 600;
            text-align: center;
        }

        .admin-table .col-actions {
            width: 180px;
            white-space: nowrap;
        }

        .admin-table .col-sort {
            width: 80px;
        }

        .admin-table .col-sort input {
            width: 60px;
            padding: 6px 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            text-align: center;
            font-size: 0.9rem;
            transition: 0.3s;
        }

        .admin-table .col-sort input:focus {
            border-color: #f59e0b;
            outline: none;
        }

        .admin-table .col-photo {
            width: 80px;
        }

        .admin-table .col-photo img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
            background: #e2e8f0;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 14px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-badge.active {
            background: #dcfce7;
            color: #16a34a;
        }

        .status-badge.inactive {
            background: #fee2e2;
            color: #dc2626;
        }

        .inline-form {
            display: inline;
        }

        .inline-form input, .inline-form select {
            padding: 6px 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: 0.3s;
            width: 100%;
        }

        .inline-form input:focus, .inline-form select:focus {
            border-color: #f59e0b;
            outline: none;
        }

        .btn-sm {
            padding: 6px 14px;
            font-size: 0.8rem;
            border-radius: 30px;
            margin: 0 2px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-sm.btn-danger {
            background: #fee2e2;
            color: #dc2626;
        }

        .btn-sm.btn-danger:hover {
            background: #dc2626;
            color: white;
        }

        .btn-sm.btn-primary {
            background: #f59e0b;
            color: #0f172a;
        }

        .btn-sm.btn-primary:hover {
            background: #d97706;
        }

        .btn-sm.btn-success {
            background: #dcfce7;
            color: #16a34a;
        }

        .btn-sm.btn-success:hover {
            background: #16a34a;
            color: white;
        }

        .add-row {
            background: #f8fafc;
            border-radius: 16px;
            padding: 16px 20px;
            margin: 20px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            border: 2px dashed #e2e8f0;
            transition: 0.3s;
        }

        .add-row:hover {
            border-color: #f59e0b;
            background: #fffbeb;
        }

        .add-row input, .add-row select {
            padding: 10px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 0.95rem;
            flex: 1;
            min-width: 140px;
            transition: 0.3s;
        }

        .add-row input:focus, .add-row select:focus {
            border-color: #f59e0b;
            outline: none;
        }

        .add-row .btn {
            padding: 10px 28px;
            font-size: 0.95rem;
            white-space: nowrap;
        }

        .photo-upload-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .photo-upload-row .file-label {
            background: #f1f5f9;
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            transition: 0.3s;
            border: 2px dashed #e2e8f0;
            font-weight: 500;
        }

        .photo-upload-row .file-label:hover {
            border-color: #f59e0b;
            background: #fffbeb;
        }

        .photo-upload-row input[type="file"] {
            display: none;
        }

        .search-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-bar input {
            flex: 1;
            padding: 12px 18px;
            border: 2px solid #e2e8f0;
            border-radius: 16px;
            font-size: 0.95rem;
            min-width: 200px;
            transition: 0.3s;
        }

        .search-bar input:focus {
            border-color: #f59e0b;
            outline: none;
        }

        .search-bar .btn {
            padding: 12px 30px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }

        .empty-state .icon {
            font-size: 4rem;
            display: block;
            margin-bottom: 10px;
            opacity: 0.3;
        }

        .empty-state h3 {
            color: #0f172a;
            margin-bottom: 5px;
        }

        .btn {
            display: inline-block;
            padding: 10px 28px;
            border: none;
            border-radius: 60px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }

        .btn-success {
            background: #dcfce7;
            color: #16a34a;
        }

        .btn-success:hover {
            background: #16a34a;
            color: white;
        }

        .btn-primary {
            background: #f59e0b;
            color: #0f172a;
        }

        .btn-primary:hover {
            background: #d97706;
        }

        .btn-outline {
            background: transparent;
            color: #0f172a;
            border: 2px solid #e2e8f0;
        }

        .btn-outline:hover {
            border-color: #0f172a;
            background: #0f172a;
            color: white;
        }

        @media (max-width: 768px) {
            .admin-wrapper { padding: 15px; }
            .admin-tabs a { padding: 8px 16px; font-size: 0.85rem; }
            .admin-table th, .admin-table td { padding: 8px 10px; font-size: 0.85rem; }
            .add-row { flex-direction: column; }
            .add-row input, .add-row select { width: 100%; }
            .admin-table .col-actions { width: auto; }
            .photo-upload-row { flex-direction: column; }
        }
    </style>
</head>
<body>
    <header>
        <h1>🔒 Админ-панель</h1>
        <p>Управление сайтом КВН команды</p>
    </header>

    <nav>
        <a href="index.php">Главная</a>
        <a href="awards.php">Награды 🏆</a>
        <a href="admin.php">Админ-панель 🔒</a>
        <a href="?logout=1" style="color: #cc0000;">Выйти</a>
    </nav>

    <div class="container">
        <div class="admin-wrapper">
            <!-- Вкладки -->
            <div class="admin-tabs">
                <a href="?tab=members" class="<?= $activeTab === 'members' ? 'active' : '' ?>">
                    👥 Участники <span class="badge"><?= count($members) ?></span>
                </a>
                <a href="?tab=awards" class="<?= $activeTab === 'awards' ? 'active' : '' ?>">
                    🏆 Награды <span class="badge"><?= count($awards) ?></span>
                </a>
                <a href="?tab=events" class="<?= $activeTab === 'events' ? 'active' : '' ?>">
                    🎪 Конкурсы <span class="badge"><?= count($events) ?></span>
                </a>
                <a href="?tab=gallery" class="<?= $activeTab === 'gallery' ? 'active' : '' ?>">
                    📸 Галерея <span class="badge"><?= count($gallery) ?></span>
                </a>
                <a href="?tab=bookings" class="<?= $activeTab === 'bookings' ? 'active' : '' ?>">
                    📋 Заявки <span class="badge"><?= count($bookings) ?></span>
                </a>
            </div>

            <!-- ============================================================ -->
            <!-- ===== ВКЛАДКА: УЧАСТНИКИ ===== -->
            <?php if ($activeTab === 'members'): ?>
                <h2 style="font-weight:700; font-size:1.6rem; margin-bottom:15px;">👥 Участники команды</h2>

                <form method="POST" class="add-row">
                    <?= csrf_field() ?>
                    <input type="text" name="name" placeholder="ФИО" required>
                    <input type="text" name="role" placeholder="Роль (Капитан, Игрок...)" required>
                    <input type="number" name="sort_order" placeholder="Порядок" required>
                    <button type="submit" name="add_member" class="btn btn-success">➕ Добавить</button>
                </form>

                <div class="search-bar">
                    <input type="text" id="searchMembers" placeholder="🔍 Поиск по имени или роли..." onkeyup="filterTable('membersTable', this.value)">
                    <button class="btn btn-outline" onclick="document.getElementById('searchMembers').value=''; filterTable('membersTable', '');">Сбросить</button>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table" id="membersTable">
                        <thead>
                            <tr>
                                <th class="col-id">#</th>
                                <th>ФИО</th>
                                <th>Роль</th>
                                <th class="col-sort">Порядок</th>
                                <th class="col-actions">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($members)): ?>
                                <tr><td colspan="5"><div class="empty-state"><span class="icon">👥</span><h3>Нет участников</h3><p>Добавьте первого участника!</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($members as $member): ?>
                                <tr>
                                    <td class="col-id"><?= htmlspecialchars($member['id']) ?></td>
                                    <td><strong><?= htmlspecialchars($member['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($member['role']) ?></td>
                                    <td class="col-sort">
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($member['id']) ?>">
                                            <input type="number" name="sort_order" value="<?= htmlspecialchars($member['sort_order']) ?>">
                                            <button type="submit" name="update_member" class="btn-sm btn-primary">💾</button>
                                        </form>
                                    </td>
                                    <td class="col-actions">
                                        <a href="?delete_member=<?= htmlspecialchars($member['id']) ?>&tab=members" class="btn-sm btn-danger" onclick="return confirm('Удалить участника?')">🗑 Удалить</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <!-- ============================================================ -->
            <!-- ===== ВКЛАДКА: НАГРАДЫ ===== -->
            <?php elseif ($activeTab === 'awards'): ?>
                <h2 style="font-weight:700; font-size:1.6rem; margin-bottom:15px;">🏆 Награды команды</h2>

                <form method="POST" class="add-row">
                    <?= csrf_field() ?>
                    <input type="text" name="title" placeholder="Название награды" required>
                    <input type="number" name="year" placeholder="Год" required>
                    <input type="url" name="video_url" placeholder="Ссылка на видео" required>
                    <input type="number" name="sort_order" placeholder="Порядок" required>
                    <button type="submit" name="add_award" class="btn btn-success">➕ Добавить</button>
                </form>

                <div class="search-bar">
                    <input type="text" id="searchAwards" placeholder="🔍 Поиск по названию..." onkeyup="filterTable('awardsTable', this.value)">
                    <button class="btn btn-outline" onclick="document.getElementById('searchAwards').value=''; filterTable('awardsTable', '');">Сбросить</button>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table" id="awardsTable">
                        <thead>
                            <tr>
                                <th class="col-id">#</th>
                                <th>Название</th>
                                <th>Год</th>
                                <th>Видео</th>
                                <th class="col-sort">Порядок</th>
                                <th class="col-actions">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($awards)): ?>
                                <tr><td colspan="6"><div class="empty-state"><span class="icon">🏆</span><h3>Нет наград</h3><p>Добавьте первую награду!</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($awards as $award): ?>
                                <tr>
                                    <td class="col-id"><?= htmlspecialchars($award['id']) ?></td>
                                    <td><strong><?= htmlspecialchars($award['title']) ?></strong></td>
                                    <td><?= htmlspecialchars($award['year']) ?></td>
                                    <td><a href="<?= htmlspecialchars($award['video_url']) ?>" target="_blank" style="color:#f59e0b;">🎥 Смотреть</a></td>
                                    <td class="col-sort">
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($award['id']) ?>">
                                            <input type="number" name="sort_order" value="<?= htmlspecialchars($award['sort_order']) ?>">
                                            <button type="submit" name="update_award" class="btn-sm btn-primary">💾</button>
                                        </form>
                                    </td>
                                    <td class="col-actions">
                                        <a href="?delete_award=<?= htmlspecialchars($award['id']) ?>&tab=awards" class="btn-sm btn-danger" onclick="return confirm('Удалить награду?')">🗑 Удалить</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <!-- ============================================================ -->
            <!-- ===== ВКЛАДКА: КОНКУРСЫ ===== -->
            <?php elseif ($activeTab === 'events'): ?>
                <h2 style="font-weight:700; font-size:1.6rem; margin-bottom:15px;">🎪 Конкурсы</h2>

                <form method="POST" class="add-row">
                    <?= csrf_field() ?>
                    <input type="text" name="title" placeholder="Название конкурса" required>
                    <input type="date" name="event_date" required>
                    <input type="time" name="event_time" required value="19:00">
                    <input type="text" name="place" placeholder="Место проведения" required>
                    <input type="number" name="sort_order" placeholder="Порядок" required>
                    <button type="submit" name="add_event" class="btn btn-success">➕ Добавить</button>
                </form>

                <div class="search-bar">
                    <input type="text" id="searchEvents" placeholder="🔍 Поиск по названию или месту..." onkeyup="filterTable('eventsTable', this.value)">
                    <button class="btn btn-outline" onclick="document.getElementById('searchEvents').value=''; filterTable('eventsTable', '');">Сбросить</button>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table" id="eventsTable">
                        <thead>
                            <tr>
                                <th class="col-id">#</th>
                                <th>Название</th>
                                <th>Дата</th>
                                <th>Время</th>
                                <th>Место</th>
                                <th>Статус</th>
                                <th class="col-sort">Порядок</th>
                                <th class="col-actions">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($events)): ?>
                                <tr><td colspan="8"><div class="empty-state"><span class="icon">🎪</span><h3>Нет конкурсов</h3><p>Добавьте первый конкурс!</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($events as $event): ?>
                                <tr>
                                    <td class="col-id"><?= htmlspecialchars($event['id']) ?></td>
                                    <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>
                                    <td><?= date('d.m.Y', strtotime($event['event_date'])) ?></td>
                                    <td><?= date('H:i', strtotime($event['event_time'])) ?></td>
                                    <td><?= htmlspecialchars($event['place']) ?></td>
                                    <td><span class="status-badge <?= $event['is_active'] ? 'active' : 'inactive' ?>"><?= $event['is_active'] ? 'Активен' : 'Неактивен' ?></span></td>
                                    <td class="col-sort">
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($event['id']) ?>">
                                            <input type="number" name="sort_order" value="<?= htmlspecialchars($event['sort_order']) ?>">
                                            <button type="submit" name="update_event" class="btn-sm btn-primary">💾</button>
                                        </form>
                                    </td>
                                    <td class="col-actions">
                                        <form method="POST" class="inline-form" style="display:inline-block;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($event['id']) ?>">
                                            <input type="hidden" name="title" value="<?= htmlspecialchars($event['title']) ?>">
                                            <input type="hidden" name="event_date" value="<?= htmlspecialchars($event['event_date']) ?>">
                                            <input type="hidden" name="event_time" value="<?= htmlspecialchars($event['event_time']) ?>">
                                            <input type="hidden" name="place" value="<?= htmlspecialchars($event['place']) ?>">
                                            <input type="hidden" name="sort_order" value="<?= htmlspecialchars($event['sort_order']) ?>">
                                            <input type="hidden" name="is_active" value="<?= $event['is_active'] ? 0 : 1 ?>">
                                            <button type="submit" name="update_event" class="btn-sm btn-primary">
                                                <?= $event['is_active'] ? '🔴 Выключить' : '🟢 Включить' ?>
                                            </button>
                                        </form>
                                        <a href="?delete_event=<?= htmlspecialchars($event['id']) ?>&tab=events" class="btn-sm btn-danger" onclick="return confirm('Удалить конкурс?')">🗑</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <!-- ============================================================ -->
            <!-- ===== ВКЛАДКА: ГАЛЕРЕЯ ===== -->
            <?php elseif ($activeTab === 'gallery'): ?>
                <h2 style="font-weight:700; font-size:1.6rem; margin-bottom:15px;">📸 Галерея</h2>

                <form method="POST" enctype="multipart/form-data" class="add-row">
                    <?= csrf_field() ?>
                    <div class="photo-upload-row" style="flex:1;">
                        <label class="file-label" onclick="document.getElementById('photoInput').click()">
                            📎 Выбрать фото
                            <input type="file" id="photoInput" name="photo" accept="image/*" required>
                        </label>
                        <span id="fileName" style="color:#94a3b8; font-size:0.9rem;">Файл не выбран</span>
                    </div>
                    <input type="text" name="label" placeholder="Название фото" required style="flex:1;">
                    <input type="number" name="sort_order" placeholder="Порядок" required style="width:100px;">
                    <button type="submit" name="add_photo" class="btn btn-success">➕ Добавить</button>
                </form>

                <?php if (empty($gallery)): ?>
                    <div class="empty-state">
                        <span class="icon">🖼️</span>
                        <h3>Нет фото</h3>
                        <p>Добавьте первое фото в галерею!</p>
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="admin-table-wrap">
                            <table class="admin-table" id="galleryTable">
                                <thead>
                                    <tr>
                                        <th class="col-id">#</th>
                                        <th class="col-photo">Фото</th>
                                        <th>Название</th>
                                        <th class="col-sort">Порядок</th>
                                        <th class="col-actions">Действия</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($gallery as $item): ?>
                                    <tr>
                                        <td class="col-id"><?= htmlspecialchars($item['id']) ?></td>
                                        <td class="col-photo"><img src="uploads/<?= htmlspecialchars($item['filename']) ?>" alt="<?= htmlspecialchars($item['label']) ?>"></td>
                                        <td><strong><?= htmlspecialchars($item['label']) ?></strong></td>
                                        <td class="col-sort">
                                            <input type="number" name="sort_order[<?= htmlspecialchars($item['id']) ?>]" value="<?= htmlspecialchars($item['sort_order']) ?>">
                                        </td>
                                        <td class="col-actions">
                                            <a href="?delete_photo=<?= htmlspecialchars($item['id']) ?>&tab=gallery" class="btn-sm btn-danger" onclick="return confirm('Удалить фото?')">🗑 Удалить</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" name="update_gallery_sort" class="btn btn-primary" style="margin-top:10px;">💾 Сохранить порядок</button>
                    </form>
                <?php endif; ?>

            <!-- ============================================================ -->
            <!-- ===== ВКЛАДКА: ЗАЯВКИ ===== -->
            <?php elseif ($activeTab === 'bookings'):
                $statuses = ['new' => '🟡 Новая', 'confirmed' => '🟢 Подтверждена', 'cancelled' => '🔴 Отменена'];
            ?>
                <h2 style="font-weight:700; font-size:1.6rem; margin-bottom:15px;">📋 Заявки на бронирование</h2>

                <div class="search-bar">
                    <input type="text" id="searchBookings" placeholder="🔍 Поиск по имени или телефону..." onkeyup="filterTable('bookingsTable', this.value)">
                    <button class="btn btn-outline" onclick="document.getElementById('searchBookings').value=''; filterTable('bookingsTable', '');">Сбросить</button>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table" id="bookingsTable">
                        <thead>
                            <tr>
                                <th class="col-id">#</th>
                                <th>Конкурс</th>
                                <th>Имя</th>
                                <th>Телефон</th>
                                <th>Мест</th>
                                <th>Дата заявки</th>
                                <th>IP</th>
                                <th>Статус</th>
                                <th class="col-actions">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bookings)): ?>
                                <tr><td colspan="9"><div class="empty-state"><span class="icon">📋</span><h3>Нет заявок</h3><p>Пока никто не бронировал места</p></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td class="col-id"><?= htmlspecialchars($booking['id']) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($booking['event_title']) ?></strong>
                                        <br><small style="color:#94a3b8;"><?= date('d.m.Y H:i', strtotime($booking['event_date'] . ' ' . $booking['event_time'])) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($booking['name']) ?></td>
                                    <td><?= htmlspecialchars($booking['phone']) ?></td>
                                    <td style="text-align:center; font-weight:700;"><?= $booking['seats'] ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($booking['created_at'])) ?></td>
                                    <td><small><?= htmlspecialchars($booking['ip']) ?></small></td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $booking['id'] ?>">
                                            <select name="status" onchange="this.form.submit()" style="padding:6px 12px; border:2px solid #e2e8f0; border-radius:8px; font-size:0.85rem;">
                                                <?php foreach ($statuses as $key => $label): ?>
                                                <option value="<?= $key ?>" <?= $booking['status'] === $key ? 'selected' : '' ?>>
                                                    <?= $label ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="hidden" name="update_booking_status" value="1">
                                        </form>
                                    </td>
                                    <td class="col-actions">
                                        <a href="?delete_booking=<?= $booking['id'] ?>&tab=bookings" class="btn-sm btn-danger" onclick="return confirm('Удалить заявку?')">🗑</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 КВН Команда «Смехачи из Килинчи»</p>
    </footer>

    <script>
        function filterTable(tableId, query) {
            const table = document.getElementById(tableId);
            if (!table) return;

            const rows = table.querySelectorAll('tbody tr');
            const q = query.toLowerCase().trim();

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (q === '' || text.includes(q)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        document.getElementById('photoInput')?.addEventListener('change', function(e) {
            const label = document.getElementById('fileName');
            if (this.files.length > 0) {
                label.textContent = '📎 ' + this.files[0].name;
                label.style.color = '#f59e0b';
            } else {
                label.textContent = 'Файл не выбран';
                label.style.color = '#94a3b8';
            }
        });
    </script>
</body>
</html>
