<?php
require_once 'functions.php';
$awards = getAwards();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Награды - Смехачи из Килинчи</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>🏆 Наши Награды</h1>
        <p>Каждая победа — это улыбка зрителей!</p>
    </header>

    <nav>
        <a href="index.php">Главная</a>
        <a href="awards.php">Награды 🏆</a>
        <?php if (isAdmin()): ?>
            <a href="admin.php">Админ-панель 🔒</a>
        <?php endif; ?>
    </nav>

    <div class="container">
        <div class="award-grid">
            <?php if (empty($awards)): ?>
                <p style="grid-column: 1/-1; text-align: center; font-size: 1.5em; color: #999;">Пока нет наград, но они скоро появятся! 💪</p>
            <?php endif; ?>

            <?php foreach ($awards as $award): ?>
            <div class="award-card">
                <div class="award-icon">🏅</div>
                <h3><?= htmlspecialchars($award['title']) ?></h3>
                <div class="year">📅 <?= htmlspecialchars($award['year']) ?></div>
                <?php if (!empty($award['video_url'])): ?>
                    <a href="<?= htmlspecialchars($award['video_url']) ?>" target="_blank">🎥 Смотреть видео</a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="index.php" class="btn btn-primary">⬅ Вернуться на главную</a>
        </div>
    </div>

    <!-- Модалка входа -->
    <div id="adminLoginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('adminLoginModal')">&times;</span>
            <h2 style="color: #0033a0;">🔒 Вход в админ-панель</h2>
            <form method="POST" action="admin.php" style="margin-top: 30px;">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="password" name="password" placeholder="Введите пароль" required style="width: 100%; padding: 15px; border: 2px solid #ddd; border-radius: 10px; font-size: 1.1em;">
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 15px; font-size: 1.2em;">Войти</button>
            </form>
            <p style="margin-top:15px; color:#94a3b8; font-size:0.9rem; text-align:center;">Пароль: <strong>kvnmaster2026</strong></p>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 КВН Команда «Смехачи из Килинчи»</p>
        <?php if (!isAdmin()): ?>
            <a href="#" onclick="openModal('adminLoginModal'); return false;" class="admin-link">🔑 Вход для администратора</a>
        <?php else: ?>
            <a href="admin.php" class="admin-link">🔒 Перейти в админку</a>
            <a href="admin.php?logout=1" style="color:#ef4444; margin-left:12px;">Выйти</a>
        <?php endif; ?>
    </footer>

    <script src="script.js"></script>
</body>
</html>
