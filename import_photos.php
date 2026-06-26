<?php
require_once 'functions.php';

// Проверка, что админ залогинен
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('Доступ только для администратора!');
}

$uploadDir = 'uploads/';
$files = scandir($uploadDir);
$count = 0;

foreach ($files as $file) {
    // Пропускаем . и ..
    if ($file === '.' || $file === '..') continue;

    // Проверяем, что это изображение
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) continue;

    // Проверяем, есть ли уже такое фото в БД
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gallery WHERE filename = ?");
    $stmt->execute([$file]);
    if ($stmt->fetchColumn() > 0) continue;

    // Добавляем в БД
    $label = pathinfo($file, PATHINFO_FILENAME);
    $sort_order = $count + 1;

    $stmt = $pdo->prepare("INSERT INTO gallery (filename, label, sort_order) VALUES (?, ?, ?)");
    $stmt->execute([$file, $label, $sort_order]);
    $count++;
}

echo "✅ Импортировано $count фото!";
echo "<br><a href='index.php'>Вернуться на главную</a>";
?>
