/**
 * assets/js/app.js  -  JavaScript shared by every page.
 * Page-specific scripts are added per page through $pageScripts (see includes/header.php).
 * window.APP.baseUrl is printed by includes/footer.php.
 */
(function () {
    'use strict';

    // ---- Book cover image verification & graceful serif fallback ----
    function initBookCover(cover) {
        var img = cover.querySelector('img');
        if (!img) {
            cover.classList.add('is-fallback');
            return;
        }

        function markFallback() {
            cover.classList.add('is-fallback');
        }

        function verifyLoaded() {
            if (!img.naturalWidth || img.naturalWidth <= 2 || img.naturalHeight <= 2) {
                markFallback();
            } else {
                cover.classList.remove('is-fallback');
            }
        }

        img.addEventListener('error', markFallback);
        img.addEventListener('load', verifyLoaded);

        if (img.complete) {
            verifyLoaded();
        }
    }

    document.querySelectorAll('[data-book-cover]').forEach(initBookCover);

    // ---- Category carousel controls ----
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
        var track = carousel.querySelector('[data-carousel-track]');
        var prev = carousel.querySelector('[data-carousel-prev]');
        var next = carousel.querySelector('[data-carousel-next]');
        if (!track || !prev || !next) { return; }

        function updateButtons() {
            var maxScroll = track.scrollWidth - track.clientWidth;
            prev.disabled = track.scrollLeft <= 2;
            next.disabled = maxScroll <= 2 || track.scrollLeft >= maxScroll - 2;
        }

        prev.addEventListener('click', function () {
            track.scrollBy({ left: -Math.max(240, track.clientWidth * 0.7), behavior: 'smooth' });
        });
        next.addEventListener('click', function () {
            track.scrollBy({ left: Math.max(240, track.clientWidth * 0.7), behavior: 'smooth' });
        });
        track.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);
        updateButtons();
    });

    // ---- Sidebar toggle (mobile drawer & admin sidebar) ----
    var toggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');
    if (toggle) {
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // ---- Flash alerts: close button + auto-hide for success messages ----
    function hideAlert(el) {
        el.style.transition = 'opacity .3s';
        el.style.opacity = '0';
        setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 300);
    }
    document.querySelectorAll('.alert[data-dismissible]').forEach(function (alertEl) {
        var closeBtn = alertEl.querySelector('.alert-close');
        if (closeBtn) { closeBtn.addEventListener('click', function () { hideAlert(alertEl); }); }
        if (alertEl.classList.contains('alert-success')) { setTimeout(function () { hideAlert(alertEl); }, 6000); }
    });

    // ---- Confirm dialogs: <a data-confirm="Delete this book?"> or <form data-confirm="..."> ----
    document.addEventListener('click', function (ev) {
        var el = ev.target.closest('a[data-confirm], button[data-confirm]');
        if (el && !window.confirm(el.getAttribute('data-confirm'))) { ev.preventDefault(); }
    });
    document.addEventListener('submit', function (ev) {
        var msg = ev.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { ev.preventDefault(); }
    });
})();
