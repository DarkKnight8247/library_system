/**
 * assets/js/app.js  -  JavaScript shared by every page.
 * Page-specific scripts are added per page through $pageScripts (see includes/header.php).
 * window.APP.baseUrl is printed by includes/footer.php.
 */
(function () {
    'use strict';

    // ---- Sidebar toggle (small screens) ----
    var toggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');
    if (toggle) {
        toggle.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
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
