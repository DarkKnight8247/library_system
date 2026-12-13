(function () {
    'use strict';

    var section = document.querySelector('[data-linked-list]');
    if (!section) { return; }

    var feedback = document.getElementById('linkedListFeedback');
    var countBadge = document.getElementById('linkedListCount');
    var chain = document.getElementById('linkedListChain');
    var tableWrap = document.getElementById('linkedListTableWrap');
    var emptyState = document.getElementById('linkedListEmptyState');
    var searchInput = document.getElementById('activitySearchId');
    var searchResult = document.getElementById('linkedListSearchResult');

    function showFeedback(type, message) {
        feedback.className = 'alert alert-' + type;
        feedback.querySelector('span').textContent = message;
        feedback.hidden = false;
    }

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-linked-list-delete]');
        if (!form || event.defaultPrevented) { return; }

        event.preventDefault();
        var button = form.querySelector('button[type="submit"]');
        if (button) { button.disabled = true; }

        fetch(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function (response) {
            var status = response.status;
            return response.text().then(function (body) {
                var result;
                try {
                    result = JSON.parse(body);
                } catch (error) {
                    throw new Error(
                        'The server returned an unexpected response (HTTP ' + status +
                        '). Reload the page and check that you are still signed in.'
                    );
                }
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'The linked-list node could not be removed.');
                }
                return result;
            });
        }).then(function (result) {
            var row = form.closest('tr');
            if (row) { row.remove(); }

            var rows = Array.prototype.slice.call(
                document.querySelectorAll('#linkedListTableWrap tbody tr[data-log-id]')
            );
            var ids = rows.map(function (item, index) {
                item.cells[0].textContent = String(index + 1);
                return item.getAttribute('data-log-id');
            });

            countBadge.textContent = String(result.remaining) + ' nodes';
            chain.textContent = 'HEAD' + ids.map(function (id) {
                return ' → #' + id;
            }).join('') + ' → NULL';
            tableWrap.hidden = rows.length === 0;
            emptyState.hidden = rows.length !== 0;

            if (searchInput && searchInput.value === String(result.logId) && searchResult) {
                searchResult.className = 'alert alert-info';
                searchResult.querySelector('span').textContent =
                    'Activity #' + result.logId + ' was removed from the current in-memory list.';
            }

            showFeedback('success', 'Activity #' + result.logId + ' was removed from this page only. ' +
                'Its database record is unchanged; refreshing will rebuild the complete list.');
        }).catch(function (error) {
            showFeedback('error', error.message);
        }).then(function () {
            if (button) { button.disabled = false; }
        });
    });
})();
