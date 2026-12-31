/* Banner chạy luân phiên của home/_banner.php: tự đổi, vuốt tay, chấm chọn. */
(function () {
    'use strict';
    var banner = document.querySelector('[data-home-banner]');
    if (!banner) return;
    var slides = banner.querySelectorAll('[data-home-slide]');
    var images = banner.querySelectorAll('[data-home-banner-image]');
    var buttons = banner.querySelectorAll('[data-home-slide-to]');
    var activeSlide = 0, slideTimer, swipe = null, suppressClickUntil = 0;
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    function scheduleSlide() {
        clearTimeout(slideTimer);
        if (swipe || document.hidden || reducedMotion.matches || banner.contains(document.activeElement)) return;
        slideTimer = setTimeout(function () { showSlide((activeSlide + 1) % slides.length); }, 4000);
    }
    function showSlide(next) {
        if (next < 0 || next >= slides.length) return;
        activeSlide = next;
        slides.forEach(function (slide, index) { slide.hidden = index !== next; });
        images.forEach(function (img, index) {
            img.classList.toggle('is-active', index === next);
            img.setAttribute('aria-hidden', String(index !== next));
        });
        buttons.forEach(function (dot, index) { dot.setAttribute('aria-pressed', String(index === next)); });
        scheduleSlide();
    }
    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            showSlide(Number(button.dataset.homeSlideTo));
        });
    });
    banner.addEventListener('touchstart', function (event) {
        swipe = null;
        if (event.touches.length !== 1) { scheduleSlide(); return; }
        swipe = { x: event.touches[0].clientX, y: event.touches[0].clientY };
        clearTimeout(slideTimer);
    }, { passive: true });
    banner.addEventListener('touchmove', function (event) {
        if (!swipe) return;
        if (event.touches.length !== 1) { swipe = null; scheduleSlide(); return; }
        var dx = Math.abs(event.touches[0].clientX - swipe.x);
        var dy = Math.abs(event.touches[0].clientY - swipe.y);
        // A vertical gesture belongs to page scrolling, even if the finger later turns.
        if (dy > 12 && dy > dx) { swipe = null; scheduleSlide(); }
    }, { passive: true });
    banner.addEventListener('touchend', function (event) {
        var start = swipe; swipe = null;
        if (!start || event.touches.length || event.changedTouches.length !== 1) { scheduleSlide(); return; }
        var dx = event.changedTouches[0].clientX - start.x;
        var dy = event.changedTouches[0].clientY - start.y;
        if (Math.abs(dx) >= 36 && Math.abs(dx) > Math.abs(dy) * 1.25) {
            suppressClickUntil = Date.now() + 350;
            showSlide((activeSlide + (dx < 0 ? 1 : -1) + slides.length) % slides.length);
        } else scheduleSlide();
    }, { passive: true });
    banner.addEventListener('touchcancel', function () { swipe = null; scheduleSlide(); }, { passive: true });
    banner.addEventListener('click', function (event) {
        if (Date.now() < suppressClickUntil) { event.preventDefault(); event.stopImmediatePropagation(); }
    }, true);
    banner.addEventListener('focusin', function () { clearTimeout(slideTimer); });
    banner.addEventListener('focusout', function () { setTimeout(scheduleSlide, 0); });
    document.addEventListener('visibilitychange', scheduleSlide);
    [reducedMotion].forEach(function (query) {
        if (query.addEventListener) query.addEventListener('change', scheduleSlide);
        else if (query.addListener) query.addListener(scheduleSlide);
    });
    scheduleSlide();
})();
