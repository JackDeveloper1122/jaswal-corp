<div class="left-h-cont d-flex align-items-center">
    <button class="btn d-lg-none me-3" id="sidebarToggle" style="color: #001867; font-size: 24px;">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="search-box-container d-none d-md-block">
        <div class="search-box">
            <span><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" id="globalSearchInput" placeholder="Search projects, RFIs, documents..." class="form-control" autocomplete="off">
        </div>
        <div id="globalSearchResults" class="global-search-results d-none"></div>
    </div>
</div>

<div class="right-h-cont">
    <div class="dropdown" id="notifBellDropdown" data-index-url="{{ route('notifications.index') }}" data-mark-all-url="{{ route('notifications.mark-all-read') }}" data-vapid-key="{{ config('services.vapid.public_key') }}">
        <a class="notification-icon dropdown-toggle" href="#" role="button" id="notifBellToggle"
            data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa-solid fa-bell"></i>
            <span class="notification-count d-none" id="notifCountBadge">0</span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow notif-dropdown-menu" aria-labelledby="notifBellToggle">
            <li class="notif-dropdown-header">
                <span>Notifications</span>
                <span>
                    <a href="#" id="enablePushBtn" class="d-none" title="Enable browser notifications"><i class="fa-solid fa-bell-slash"></i></a>
                    <a href="#" id="notifMarkAllRead">Mark all read</a>
                </span>
            </li>
            <li>
                <ul class="list-unstyled mb-0" id="notifList">
                    <li class="notif-empty text-center text-muted py-4 small">Loading...</li>
                </ul>
            </li>
        </ul>
    </div>
    <div class="dropdown">
        <a class="user-profile d-flex align-items-center text-decoration-none dropdown-toggle" href="#"
            role="button" id="userProfileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="{{ auth()->user()->profile_photo_url }}" alt="User" class="rounded-circle"
                style="width: 35px; height: 35px; object-fit: cover;">
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a></li>
            <li>
                <hr class="dropdown-divider">
            </li>
            <li>
                <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    Logout
                </a>

                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </li>
        </ul>
    </div>
</div>

<!-- Enable Push Notifications Top Bar (persistent reminder after "Maybe Later") -->
<div class="push-top-bar d-none" id="pushTopBar">
    <div class="push-top-bar-inner">
        <i class="fa-solid fa-bell"></i>
        <span>Stay updated &mdash; enable notifications to get real-time alerts for RFIs, approvals, and more.</span>
        <button type="button" id="pushTopBarEnableBtn">Enable Notifications</button>
    </div>
    <button type="button" id="pushTopBarCloseBtn" aria-label="Dismiss">&times;</button>
</div>

<!-- Enable Push Notifications Prompt -->
<div class="modal fade" id="enablePushModal" tabindex="-1" aria-labelledby="enablePushModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center p-4 pt-5">
                <div class="push-prompt-icon mx-auto mb-3">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <h5 class="modal-title d-block mb-2" id="enablePushModalLabel">Stay Updated in Real Time</h5>
                <div class="modal-subtitle mb-4">
                    Turn on notifications to get instantly alerted about RFIs, approvals, and other updates
                    &mdash; even when you're not on this page.
                </div>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-secondary px-4" id="pushPromptLaterBtn" data-bs-dismiss="modal">
                        Maybe Later
                    </button>
                    <button type="button" class="btn px-4 fw-bold text-white" id="pushPromptEnableBtn"
                        style="background-color: #001867; border: none;">
                        <i class="fa-solid fa-bell me-1"></i> Enable Notifications
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const input = document.getElementById('globalSearchInput');
    const panel = document.getElementById('globalSearchResults');
    if (!input || !panel) return;

    const searchUrl = "{{ route('sub-contractor.search') }}";
    const groupLabels = { projects: 'Projects', rfis: 'RFIs', submittals: 'Submittals', documents: 'Documents' };
    let debounceTimer = null;
    let activeController = null;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function renderResults(data) {
        const groups = Object.keys(groupLabels).filter(key => data[key] && data[key].length);

        if (!groups.length) {
            panel.innerHTML = '<div class="gs-empty">No results found.</div>';
            return;
        }

        let html = '';
        groups.forEach(function(key) {
            html += '<div class="gs-group-label">' + groupLabels[key] + '</div>';
            data[key].forEach(function(item) {
                html += '<a href="' + item.url + '" class="gs-item">'
                    + '<span class="gs-item-title">' + escapeHtml(item.title) + '</span>'
                    + '<span class="gs-item-subtitle">' + escapeHtml(item.subtitle) + '</span>'
                    + '</a>';
            });
        });

        panel.innerHTML = html;
    }

    input.addEventListener('input', function() {
        const q = this.value.trim();
        clearTimeout(debounceTimer);

        if (q.length < 2) {
            panel.classList.add('d-none');
            return;
        }

        debounceTimer = setTimeout(function() {
            if (activeController) activeController.abort();
            activeController = new AbortController();

            panel.innerHTML = '<div class="gs-loading">Searching...</div>';
            panel.classList.remove('d-none');

            fetch(searchUrl + '?q=' + encodeURIComponent(q), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                signal: activeController.signal,
            })
                .then(function(res) { return res.json(); })
                .then(renderResults)
                .catch(function(err) {
                    if (err.name !== 'AbortError') {
                        panel.innerHTML = '<div class="gs-empty">Something went wrong. Please try again.</div>';
                    }
                });
        }, 300);
    });

    input.addEventListener('focus', function() {
        if (panel.innerHTML.trim() && this.value.trim().length >= 2) {
            panel.classList.remove('d-none');
        }
    });

    document.addEventListener('click', function(e) {
        if (!panel.contains(e.target) && e.target !== input) {
            panel.classList.add('d-none');
        }
    });
})();
</script>
