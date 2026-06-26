// ========== ГАЛЕРЕЯ ==========
let currentSlide = 0;
let slides = [];
let autoSlideInterval = null;

function initGallery() {
    slides = document.querySelectorAll('.gallery-slide');
    if (slides.length === 0) return;

    const dots = document.querySelectorAll('.gallery-dot');
    const track = document.querySelector('.gallery-track');

    if (!track) return;

    goToSlide(0);
    startAutoSlide();
}

function goToSlide(index) {
    const track = document.querySelector('.gallery-track');
    const dots = document.querySelectorAll('.gallery-dot');

    if (!track || slides.length === 0) return;

    if (index < 0) index = slides.length - 1;
    if (index >= slides.length) index = 0;

    currentSlide = index;
    track.style.transform = `translateX(-${index * 100}%)`;

    dots.forEach((dot, i) => {
        dot.classList.toggle('active', i === index);
    });
}

function prevSlide() {
    stopAutoSlide();
    goToSlide(currentSlide - 1);
    startAutoSlide();
}

function nextSlide() {
    stopAutoSlide();
    goToSlide(currentSlide + 1);
    startAutoSlide();
}

function startAutoSlide() {
    stopAutoSlide();
    autoSlideInterval = setInterval(() => {
        goToSlide(currentSlide + 1);
    }, 5000);
}

function stopAutoSlide() {
    if (autoSlideInterval) {
        clearInterval(autoSlideInterval);
        autoSlideInterval = null;
    }
}

function openPhotoModal(element) {
    const modal = document.getElementById('photoModal');
    const img = modal.querySelector('img');

    const imgElement = element.querySelector('img');
    if (imgElement) {
        img.src = imgElement.src;
        img.alt = imgElement.alt || 'Фото выступления';
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    } else {
        alert('Фото будет добавлено позже! 📸');
    }
}

function closePhotoModal() {
    const modal = document.getElementById('photoModal');
    modal.classList.remove('active');
    document.body.style.overflow = 'auto';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePhotoModal();
        closeModal('phoneModal');
        closeModal('cardModal');
        closeModal('adminLoginModal');
        closeModal('bookingModal');
    }
});

// ========== ПАРАЛЛАКС ==========
function initParallax() {
    const items = document.querySelectorAll('.parallax-item');

    items.forEach(item => {
        item.style.transform = 'translateY(40px)';
        item.style.opacity = '0';
        item.style.transition = 'all 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
    });

    document.addEventListener('scroll', function() {
        items.forEach(item => {
            const rect = item.getBoundingClientRect();
            if (rect.top < window.innerHeight - 100 && rect.bottom > 0) {
                if (!item.classList.contains('visible')) {
                    item.classList.add('visible');
                    item.style.transform = 'translateY(0)';
                    item.style.opacity = '1';
                }
            }
        });
    });
}

// ========== КНОПКИ ПОДЕЛИТЬСЯ ==========
function shareToVK() {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent('🎭 КВН Команда "Смехачи из Килинчи"');
    window.open(`https://vk.com/share.php?url=${url}&title=${title}`, '_blank', 'width=600,height=400');
}

function shareToTG() {
    const url = encodeURIComponent(window.location.href);
    const text = encodeURIComponent('🎭 КВН Команда "Смехачи из Килинчи" - заходите посмотреть!');
    window.open(`https://t.me/share/url?url=${url}&text=${text}`, '_blank', 'width=600,height=400');
}

function shareToWhatsApp() {
    const url = encodeURIComponent(window.location.href);
    const text = encodeURIComponent('🎭 КВН Команда "Смехачи из Килинчи" - заходите посмотреть!');
    window.open(`https://wa.me/?text=${text}%20${url}`, '_blank');
}

function copyLink() {
    const url = window.location.href;
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(() => {
            showToast('Ссылка скопирована! 📋');
        }).catch(() => {
            fallbackCopy(url);
        });
    } else {
        fallbackCopy(url);
    }
}

function fallbackCopy(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    document.body.appendChild(textarea);
    textarea.select();
    try {
        document.execCommand('copy');
        showToast('Ссылка скопирована! 📋');
    } catch (e) {
        showToast('Не удалось скопировать. Попробуйте вручную.');
    }
    document.body.removeChild(textarea);
}

function showToast(message) {
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        toast.style.cssText = `
            position: fixed;
            bottom: 100px;
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            color: white;
            padding: 14px 32px;
            border-radius: 60px;
            font-weight: 600;
            font-size: 1rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            z-index: 9999;
            opacity: 0;
            transition: all 0.3s ease;
            pointer-events: none;
            font-family: 'Inter', sans-serif;
        `;
        document.body.appendChild(toast);
    }

    toast.textContent = message;
    toast.style.opacity = '1';
    toast.style.transform = 'translateX(-50%) translateY(0)';

    clearTimeout(toast._timeout);
    toast._timeout = setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) translateY(20px)';
    }, 2500);
}

// ========== КНОПКА НАВЕРХ ==========
function initScrollTop() {
    const btn = document.querySelector('.scroll-top');
    if (!btn) return;

    window.addEventListener('scroll', function() {
        if (window.scrollY > 500) {
            btn.classList.add('visible');
        } else {
            btn.classList.remove('visible');
        }
    });

    btn.addEventListener('click', function() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ========== МОДАЛКИ ==========
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
    document.body.style.overflow = 'hidden';
    // Обновляем капчу при открытии
    if (modalId === 'bookingModal') {
        generateCaptcha();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    if (event.target.classList.contains('photo-modal')) {
        closePhotoModal();
    }
}

function showPhone() {
    openModal('phoneModal');
}

function showCard() {
    openModal('cardModal');
}

// ========== КАПЧА ==========
function generateCaptcha() {
    const num1 = Math.floor(Math.random() * 9) + 1;
    const num2 = Math.floor(Math.random() * 9) + 1;

    const num1El = document.getElementById('captchaNum1');
    const num2El = document.getElementById('captchaNum2');
    const resultEl = document.getElementById('captchaResult');

    if (num1El && num2El && resultEl) {
        num1El.textContent = num1;
        num2El.textContent = num2;
        resultEl.value = num1 + num2;
    }
}

// ========== ИНИЦИАЛИЗАЦИЯ ==========
document.addEventListener('DOMContentLoaded', function() {
    initGallery();
    initParallax();
    initScrollTop();
    generateCaptcha();
});
