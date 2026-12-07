(function () {
    const bellWrapper = document.getElementById('notifBellDropdown');
    const list = document.getElementById('notifList');
    const countBadge = document.getElementById('notifCountBadge');
    const markAllBtn = document.getElementById('notifMarkAllRead');
    if (!bellWrapper || !list || !countBadge) return;

    const indexUrl = bellWrapper.dataset.indexUrl;
    const markAllUrl = bellWrapper.dataset.markAllUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function updateBadge(count) {
        if (count > 0) {
            countBadge.textContent = count > 99 ? '99+' : count;
            countBadge.classList.remove('d-none');
        } else {
            countBadge.classList.add('d-none');
        }
    }

    function renderList(notifications) {
        if (!notifications.length) {
            list.innerHTML = '<li class="notif-empty">'
                + '<span class="notif-empty-icon"><i class="fa-regular fa-bell"></i></span>'
                + '<span class="notif-empty-title">You\'re all caught up</span>'
                + '<span class="notif-empty-sub">No notifications yet.</span>'
                + '</li>';
            return;
        }

        list.innerHTML = notifications.map(function (n) {
            return '<li>'
                + '<a class="dropdown-item notif-item' + (n.read ? '' : ' notif-unread') + '" href="' + n.open_url + '">'
                + '<span class="notif-icon notif-icon-' + n.level + '"><i class="fa-solid ' + n.icon + '"></i></span>'
                + '<span class="notif-text">'
                + '<span class="notif-title-row">'
                + '<span class="notif-title">' + escapeHtml(n.title) + '</span>'
                + (n.read ? '' : '<span class="notif-dot"></span>')
                + '</span>'
                + '<span class="notif-body">' + escapeHtml(n.body) + '</span>'
                + '<span class="notif-time">' + escapeHtml(n.created_at_human) + '</span>'
                + '</span>'
                + '</a>'
                + '</li>';
        }).join('');
    }

    function fetchNotifications() {
        fetch(indexUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                updateBadge(data.unread_count);
                renderList(data.notifications);
            })
            .catch(function () {});
    }

    bellWrapper.addEventListener('shown.bs.dropdown', fetchNotifications);

    if (markAllBtn) {
        markAllBtn.addEventListener('click', function (e) {
            e.preventDefault();
            fetch(markAllUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            })
                .then(fetchNotifications)
                .catch(function () {});
        });
    }

    fetchNotifications();
    setInterval(fetchNotifications, 45000);
})();
