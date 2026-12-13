/**
 * assets/js/books.js  -  convenience checks for the add/edit book form.
 * The server repeats every rule (src/helpers/validation.php), so this only saves a round trip.
 */
(function () {
    'use strict';

    var form = document.getElementById('bookForm');
    if (!form) { return; }

    var isbn  = form.elements['isbn'];
    var total = form.elements['total_copies'];
    var avail = form.elements['available_copies'];
    var held  = parseInt(form.getAttribute('data-held') || '0', 10);   // copies on loan / held (edit page)
    var isAdd = form.getAttribute('data-mode') === 'add';

    // New book: while the user has not typed their own "available", keep it equal to "total".
    var availTouched = avail.value !== '' && !isAdd;
    avail.addEventListener('input', function () { availTouched = true; });
    total.addEventListener('input', function () {
        if (isAdd && !availTouched) { avail.value = total.value; }
        checkCopies();
    });
    avail.addEventListener('input', checkCopies);

    function checkCopies() {
        var t = parseInt(total.value, 10), a = parseInt(avail.value, 10);
        total.setCustomValidity('');
        avail.setCustomValidity('');
        if (!isNaN(t) && t < held) {
            total.setCustomValidity('Total copies cannot be lower than the ' + held + ' copies on loan or held.');
        }
        if (!isNaN(t) && !isNaN(a)) {
            if (a > t) { avail.setCustomValidity('Available copies cannot be more than total copies.'); }
            else if (!isAdd && a > t - held) { avail.setCustomValidity('Only ' + Math.max(0, t - held) + ' copies can be on the shelf.'); }
        }
    }

    function isbnOk(v) {
        v = v.replace(/[\s-]+/g, '');
        if (!/^\d+$/.test(v)) { return false; }
        var i, sum = 0;
        if (v.length === 13) {
            for (i = 0; i < 12; i++) { sum += parseInt(v.charAt(i), 10) * (i % 2 === 0 ? 1 : 3); }
            return (10 - sum % 10) % 10 === parseInt(v.charAt(12), 10);
        }
        if (v.length === 10) {
            for (i = 0; i < 10; i++) { sum += parseInt(v.charAt(i), 10) * (10 - i); }
            return sum % 11 === 0;
        }
        return false;
    }
    isbn.addEventListener('input', function () {
        isbn.setCustomValidity(isbn.value === '' || isbnOk(isbn.value) ? '' : 'Enter a valid 10 or 13 digit ISBN (hyphens allowed).');
    });

    form.addEventListener('submit', function () { checkCopies(); });
    checkCopies();
    isbn.dispatchEvent(new Event('input'));
})();
