<?php
require_once 'functions.php';

$members = getMembers();
$events = getEvents();
$gallery = getGallery();
$nextEvent = getNextEvent();
$teacher = null;
$players = [];

foreach ($members as $member) {
    if (strpos(strtolower($member['role']), 'учитель') !== false) {
        $teacher = $member;
    } else {
        $players[] = $member;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Смехачи из Килинчи – КВН команда</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Смехачи <span>из Килинчи</span></h1>
        <p>Чемпионы по духу, короли юмора</p>
    </header>

    <nav>
        <a href="index.php">Главная</a>
        <a href="awards.php">Награды</a>
        <?php if (isAdmin()): ?>
            <a href="admin.php">Админ-панель</a>
        <?php endif; ?>
    </nav>

    <div class="container">
        <!-- ===== УВЕДОМЛЕНИЯ ===== -->
        <?php if (isset($_GET['booking']) && $_GET['booking'] === 'success'): ?>
            <div style="background:#dcfce7; border:2px solid #16a34a; border-radius:20px; padding:20px 30px; margin-bottom:30px; text-align:center;">
                <h3 style="color:#16a34a; font-size:1.5rem;">✅ Заявка отправлена!</h3>
                <p style="color:#166534;">Мы свяжемся с вами в ближайшее время для подтверждения бронирования.</p>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['booking']) && $_GET['booking'] === 'error'): ?>
            <div style="background:#fee2e2; border:2px solid #dc2626; border-radius:20px; padding:20px 30px; margin-bottom:30px; text-align:center;">
                <h3 style="color:#dc2626; font-size:1.5rem;">❌ Ошибка</h3>
                <p style="color:#991b1b;"><?= htmlspecialchars($_GET['message'] ?? 'Что-то пошло не так. Попробуйте позже.') ?></p>
            </div>
        <?php endif; ?>

        <!-- ===== УЧИТЕЛЬ ===== -->
        <?php if ($teacher): ?>
        <section>
            <div class="section-title">Наш <span class="highlight">Учитель</span></div>
            <div class="teacher-wrapper">
                <div class="teacher-card">
                    <div class="teacher-avatar">👨‍🏫</div>
                    <div class="teacher-info">
                        <h3><?= htmlspecialchars($teacher['name']) ?></h3>
                        <div class="role"><?= htmlspecialchars($teacher['role']) ?></div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- ===== ИГРОКИ ===== -->
        <section>
            <div class="section-title">Состав <span class="highlight">команды</span></div>
            <div class="member-grid">
                <?php foreach ($players as $player): ?>
                <div class="member-card">
                    <div class="member-avatar">🎭</div>
                    <h3><?= htmlspecialchars($player['name']) ?></h3>
                    <div class="role"><?= htmlspecialchars($player['role']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ===== ГАЛЕРЕЯ ===== -->
        <section>
            <div class="section-title">Фото с <span class="highlight">выступлений</span></div>

            <?php if (empty($gallery)): ?>
                <div style="text-align: center; padding: 60px 20px; background: #f8fafc; border-radius: 30px;">
                    <div style="font-size: 4rem; opacity: 0.3;">🖼️</div>
                    <p style="color: #94a3b8; font-size: 1.2rem; margin-top: 10px;">Фото пока нет, но скоро появятся!</p>
                </div>
            <?php else: ?>
                <div class="gallery-wrapper">
                    <div class="gallery-track">
                        <?php foreach ($gallery as $item): ?>
                        <div class="gallery-slide" onclick="openPhotoModal(this)">
                            <img src="uploads/<?= htmlspecialchars($item['filename']) ?>" alt="<?= htmlspecialchars($item['label']) ?>">
                            <div class="slide-label"><?= htmlspecialchars($item['label']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="gallery-nav">
                    <?php foreach ($gallery as $index => $item): ?>
                    <button class="gallery-dot <?= $index === 0 ? 'active' : '' ?>" onclick="goToSlide(<?= $index ?>)"></button>
                    <?php endforeach; ?>
                </div>

                <div class="gallery-arrows">
                    <button class="gallery-arrow" onclick="prevSlide()">‹</button>
                    <button class="gallery-arrow" onclick="nextSlide()">›</button>
                </div>
            <?php endif; ?>
        </section>

        <!-- ===== ПАРАЛЛАКС-БЛОК ===== -->
        <section class="parallax-section">
            <h2>КВН — это <span style="color: #f59e0b;">жизнь</span></h2>
            <p>Мы заряжаем позитивом, побеждаем юмором и дарим улыбки каждому зрителю</p>

            <div class="parallax-content">
                <div class="parallax-item">
                    <span class="number">10+</span>
                    <span class="label">Лет в КВН</span>
                </div>
                <div class="parallax-item">
                    <span class="number">50+</span>
                    <span class="label">Выступлений</span>
                </div>
                <div class="parallax-item">
                    <span class="number">15</span>
                    <span class="label">Наград</span>
                </div>
                <div class="parallax-item">
                    <span class="number">∞</span>
                    <span class="label">Улыбок зрителей</span>
                </div>
            </div>
        </section>

        <!-- ===== ТАЙМЕР ДО СЛЕДУЮЩЕГО КОНКУРСА ===== -->
        <?php if ($nextEvent):
            $eventDateTime = strtotime($nextEvent['event_date'] . ' ' . $nextEvent['event_time']);
            $timeLeft = $eventDateTime - time();
            $days = floor($timeLeft / 86400);
            $hours = floor(($timeLeft % 86400) / 3600);
            $minutes = floor(($timeLeft % 3600) / 60);
        ?>
        <div class="timer-section" style="text-align:center; padding:40px 20px; background: #0f172a; border-radius: 30px; margin: 40px 0;">
            <h3 style="color:#f59e0b; font-weight:700; font-size:1.8rem;">⏰ До выступления осталось</h3>
            <div style="display:flex; justify-content:center; gap:30px; margin-top:20px; flex-wrap:wrap;">
                <div style="background:rgba(255,255,255,0.05); padding:20px 30px; border-radius:20px; min-width:80px;">
                    <span style="font-size:3rem; font-weight:900; color:white;"><?= max(0, $days) ?></span>
                    <span style="color:#94a3b8; display:block;">дней</span>
                </div>
                <div style="background:rgba(255,255,255,0.05); padding:20px 30px; border-radius:20px; min-width:80px;">
                    <span style="font-size:3rem; font-weight:900; color:white;"><?= max(0, $hours) ?></span>
                    <span style="color:#94a3b8; display:block;">часов</span>
                </div>
                <div style="background:rgba(255,255,255,0.05); padding:20px 30px; border-radius:20px; min-width:80px;">
                    <span style="font-size:3rem; font-weight:900; color:white;"><?= max(0, $minutes) ?></span>
                    <span style="color:#94a3b8; display:block;">минут</span>
                </div>
            </div>
            <p style="color:#94a3b8; margin-top:15px;">
                📍 <?= htmlspecialchars($nextEvent['place']) ?>
                | 🕐 <?= date('d.m.Y H:i', strtotime($nextEvent['event_date'] . ' ' . $nextEvent['event_time'])) ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- ===== КОНКУРСЫ ===== -->
        <section>
            <div class="section-title">Ближайшие <span class="highlight">конкурсы</span></div>
            <div class="events-wrapper">
                <?php foreach ($events as $event): ?>
                <div class="event-item">
                    <h3><?= htmlspecialchars($event['title']) ?></h3>
                    <div class="date">📅 <?= date('d.m.Y', strtotime($event['event_date'])) ?></div>
                    <div class="time">🕐 <?= date('H:i', strtotime($event['event_time'])) ?></div>
                    <div class="place">📍 <?= htmlspecialchars($event['place']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="actions">
                <button class="btn btn-primary" onclick="openModal('bookingModal')">📝 Забронировать</button>
            </div>
        </section>


        <!-- ===== КНОПКИ ПОДЕЛИТЬСЯ ===== -->
<section class="share-section">
    <p>✨ Присоединяйтесь к нам в соцсетях!</p>
    <div class="share-buttons">
        <a href="https://vk.ru/invite/siWGpW4" target="_blank" class="share-btn vk">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="white"><path d="M21.622 6.701c.138-.463 0-.72-.553-.72h-2.114c-.464 0-.678.244-.794.514 0 0-.93 2.263-2.247 3.735-.425.425-.619.56-.852.56-.116 0-.284-.135-.284-.598V6.701c0-.464-.132-.72-.51-.72h-2.835c-.291 0-.466.216-.466.424 0 .445.659.549.727 1.804v2.728c0 .597-.107.707-.34.707-.619 0-2.125-2.274-3.017-4.876-.175-.507-.352-.711-.818-.711H5.13c-.497 0-.596.244-.596.514 0 .484.62 2.885 2.886 6.061 1.513 2.177 3.646 3.363 5.587 3.363 1.165 0 1.309-.262 1.309-.713v-1.645c0-.497.105-.596.455-.596.258 0 .7.126 1.732 1.096 1.18 1.18 1.374 1.706 2.038 1.706h2.114c.497 0 .746-.262.602-.776-.157-.484-.72-1.187-1.468-2.02-.425-.498-1.062-1.034-1.254-1.302-.27-.35-.193-.507 0-.82 0 0 2.217-3.12 2.448-4.179z"/></svg>
            ВКонтакте
        </a>
        <button class="share-btn copy" onclick="copyLink()">
            📋 Копировать ссылку
        </button>
    </div>
</section>
    </div>

    <!-- ===== МОДАЛКА БРОНИРОВАНИЯ ===== -->
    <div id="bookingModal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <span class="close" onclick="closeModal('bookingModal')">&times;</span>
            <h2>📝 Забронировать места</h2>
            <p style="color:#64748b; margin-bottom:15px;">Заполните форму, и мы свяжемся с вами!</p>

            <form method="POST" action="booking.php" id="bookingForm">
                <?= csrf_field() ?>

                <!-- Имя -->
                <div style="margin-bottom:12px;">
                    <input type="text" name="name" placeholder="Ваше имя" required
                           style="width:100%; padding:14px; border:2px solid #e2e8f0; border-radius:12px; font-size:1rem;">
                </div>

                <!-- Телефон -->
                <div style="margin-bottom:12px;">
                    <input type="tel" name="phone" placeholder="Номер телефона (например: +7 999 123-45-67)" required
                           style="width:100%; padding:14px; border:2px solid #e2e8f0; border-radius:12px; font-size:1rem;">
                </div>

                <!-- Конкурс -->
                <div style="margin-bottom:12px;">
                    <select name="event_id" required
                            style="width:100%; padding:14px; border:2px solid #e2e8f0; border-radius:12px; font-size:1rem;">
                        <option value="">-- Выберите конкурс --</option>
                        <?php foreach ($events as $event): ?>
                        <option value="<?= $event['id'] ?>">
                            <?= htmlspecialchars($event['title']) ?>
                            (<?= date('d.m.Y', strtotime($event['event_date'])) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Количество мест -->
                <div style="margin-bottom:12px;">
                    <input type="number" name="seats" value="2" min="1" max="20" required
                           style="width:100%; padding:14px; border:2px solid #e2e8f0; border-radius:12px; font-size:1rem;">
                </div>

                <!-- Капча -->
                <div style="margin-bottom:15px; background:#f8fafc; padding:15px; border-radius:12px;">
                    <label style="font-weight:600; display:block; margin-bottom:8px;">
                        🛡️ Проверка: сколько будет <span id="captchaNum1"><?= rand(1, 9) ?></span> + <span id="captchaNum2"><?= rand(1, 9) ?></span>?
                    </label>
                    <input type="text" name="captcha" placeholder="Введите ответ" required
                           style="width:100%; padding:12px; border:2px solid #e2e8f0; border-radius:12px; font-size:1rem;"
                           autocomplete="off">
                    <input type="hidden" name="captcha_result" id="captchaResult" value="">
                </div>

                <button type="submit" class="btn btn-primary"
                        style="width:100%; font-size:1.1rem; padding:14px;">
                    ✅ Отправить заявку
                </button>

                <p style="text-align:center; margin-top:10px; font-size:0.85rem; color:#94a3b8;">
                    🛡️ Защита от спама | Никакой регистрации
                </p>
            </form>
        </div>
    </div>

    <!-- ===== ДРУГИЕ МОДАЛКИ ===== -->
    <div id="phoneModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('phoneModal')">&times;</span>
            <h2>📞 Забронировать</h2>
            <p>Позвоните нашему руководителю:</p>
            <div class="phone-number">+7 (999) 123-45-67</div>
            <p style="color:#64748b;">Режим работы: 10:00 – 20:00</p>
        </div>
    </div>


    <div id="adminLoginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('adminLoginModal')">&times;</span>
            <h2>🔒 Вход для админа</h2>
            <form method="POST" action="admin.php">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="password" name="password" placeholder="Введите пароль" required>
                <button type="submit" class="btn btn-primary" style="width:100%; margin-top:16px;">Войти</button>
            </form>
            <p style="margin-top:16px; color:#94a3b8; font-size:0.9rem; text-align:center;">Пароль: <strong>kvnmaster2026</strong></p>
        </div>
    </div>

    <!-- ===== ФОТО-МОДАЛКА ===== -->
    <div id="photoModal" class="photo-modal" onclick="closePhotoModal()">
        <span class="close" onclick="closePhotoModal()">&times;</span>
        <img src="" alt="Фото" onclick="event.stopPropagation()">
    </div>

    <!-- ===== КНОПКА НАВЕРХ ===== -->
    <button class="scroll-top" onclick="window.scrollTo({top:0,behavior:'smooth'})">↑</button>

    <footer>
        <p>&copy; 2026 КВН Команда «Смехачи из Килинчи»</p>
        <p style="font-size:0.9rem; opacity:0.6;">Все права защищены юмором</p>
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
