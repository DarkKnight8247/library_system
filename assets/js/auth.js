/**
 * assets/js/auth.js  -  login and registration pages (loaded through $pageScripts).
 * 1. Show / Hide password buttons.
 * 2. Live form validation: required, pattern, minlength, email, "letter + number", "passwords match".
 *    Messages appear under each field. The server repeats every check (never trust the browser).
 */
(function () {
    'use strict';

    // ---- 0. Smooth sliding role toggle (Member <-> Librarian) ----
    // When native Cross-Document View Transitions (@view-transition) are supported,
    // let normal link navigation morph role-active-pill natively without artificial delay.
    var supportsCrossDocVT = typeof window.CSSViewTransitionRule !== 'undefined';
    var roleSwitch = document.querySelector('[data-role-switch]');
    if (roleSwitch && !supportsCrossDocVT) {
        var stage = document.querySelector('[data-auth-stage]');
        var asideContent = document.querySelector('.auth-aside-content');
        var tabs = roleSwitch.querySelectorAll('[data-role-tab]');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (ev) {
                if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0) { return; }
                var targetRole = tab.getAttribute('data-role-tab');
                if (!targetRole || tab.classList.contains('active')) {
                    ev.preventDefault();
                    return;
                }

                ev.preventDefault();
                roleSwitch.setAttribute('data-active-role', targetRole);
                tabs.forEach(function (t) {
                    var isTarget = t === tab;
                    t.classList.toggle('active', isTarget);
                    t.setAttribute('aria-selected', isTarget ? 'true' : 'false');
                });

                if (stage) { stage.classList.add('is-switching'); }
                if (asideContent) { asideContent.classList.add('is-switching'); }

                window.setTimeout(function () {
                    window.location.href = tab.href;
                }, 230);
            });
        });
    }

    // ---- 1. Show / Hide password ----
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentNode.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // ---- 2. Validation ----
    function errorBox(field) {
        var group = field.closest('.form-group');
        var box = group.querySelector('.form-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'form-error';
            group.appendChild(box);
        }
        return box;
    }

    function messageFor(field) {
        var v = field.validity;
        if (v.valueMissing)    { return field.getAttribute('data-msg-required') || 'This field is required.'; }
        if (v.customError)     { return field.validationMessage; }
        if (v.typeMismatch)    { return field.getAttribute('data-msg-type') || 'Please enter a valid value.'; }
        if (v.patternMismatch) { return field.getAttribute('data-msg-pattern') || 'Please match the requested format.'; }
        if (v.tooShort)        { return 'Please use at least ' + field.getAttribute('minlength') + ' characters.'; }
        if (v.tooLong)         { return 'Please use at most ' + field.getAttribute('maxlength') + ' characters.'; }
        return field.validationMessage;
    }

    function applyCustomRules(field) {
        field.setCustomValidity('');
        if (field.hasAttribute('data-password-rule') && field.value !== '' &&
            !(/[A-Za-z]/.test(field.value) && /\d/.test(field.value))) {
            field.setCustomValidity('Password must contain at least one letter and one number.');
        }
        var otherId = field.getAttribute('data-match');
        if (otherId) {
            var other = document.getElementById(otherId);
            if (other && field.value !== other.value) {
                field.setCustomValidity('Passwords do not match.');
            }
        }
    }

    function validateField(field) {
        applyCustomRules(field);
        var ok = field.checkValidity();
        var box = errorBox(field);
        box.textContent = ok ? '' : messageFor(field);
        field.classList.toggle('is-invalid', !ok);
        return ok;
    }

    function fieldsOf(form) {
        return Array.prototype.filter.call(form.elements, function (el) {
            return /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName) && el.type !== 'hidden' && el.type !== 'submit' && el.type !== 'button';
        });
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var fields = fieldsOf(form);

        fields.forEach(function (field) {
            field.addEventListener('blur', function () { if (field.value !== '' || field.classList.contains('is-invalid')) { validateField(field); } });
            field.addEventListener('input', function () {
                if (field.classList.contains('is-invalid')) { validateField(field); }
                // When the password changes, re-check the confirmation box too.
                var confirmBox = form.querySelector('[data-match="' + field.id + '"]');
                if (confirmBox && confirmBox.value !== '') { validateField(confirmBox); }
            });
        });

        form.addEventListener('submit', function (ev) {
            var firstBad = null;
            fields.forEach(function (field) {
                if (!validateField(field) && !firstBad) { firstBad = field; }
            });
            if (firstBad) {
                ev.preventDefault();
                firstBad.focus();
                return;
            }
            var btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.setAttribute('data-label', btn.textContent); btn.textContent = 'Please wait...'; }
        });
    });

    // Coming back with the Back button: make the submit button usable again.
    window.addEventListener('pageshow', function (ev) {
        if (!ev.persisted) { return; }
        document.querySelectorAll('form[data-validate] button[type="submit"]').forEach(function (btn) {
            btn.disabled = false;
            if (btn.getAttribute('data-label')) { btn.textContent = btn.getAttribute('data-label'); }
        });
    });
})();
