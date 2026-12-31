<style>
    /* Scoped to the GC sidebar only — does not touch the shared .jc-sidebar
       rules other roles still use, so this can be rolled out role-by-role. */
    .jc-sidebar.jc-sidebar-pro {
        display: flex;
        flex-direction: column;
        padding: 0;
        height: 100vh;
        overflow: hidden;
    }

    .jc-sidebar-pro__brand {
        flex-shrink: 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        padding: 24px 22px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .jc-sidebar-pro__brand img {
        width: 140px;
    }

    .jc-sidebar-pro__nav {
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 18px 16px 12px;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
    }

    .jc-sidebar-pro__nav::-webkit-scrollbar {
        width: 5px;
    }

    .jc-sidebar-pro__nav::-webkit-scrollbar-thumb {
        background-color: rgba(255, 255, 255, 0.18);
        border-radius: 10px;
    }

    .jc-sidebar-pro__section {
        margin-bottom: 22px;
    }

    .jc-sidebar-pro__section:last-child {
        margin-bottom: 8px;
    }

    .jc-sidebar-pro__section-label {
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.38);
        padding: 0 10px;
        margin-bottom: 8px;
    }

    .jc-sidebar-pro__nav ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .jc-sidebar-pro__nav li {
        margin-bottom: 2px;
    }

    .jc-sidebar-pro__nav a {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 10px 12px;
        border-radius: 8px;
        color: #C7CBDA;
        font-size: 14px;
        font-weight: 500;
        letter-spacing: 0.01em;
        text-decoration: none;
        position: relative;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .jc-sidebar-pro__nav a i {
        width: 17px;
        flex-shrink: 0;
        text-align: center;
        font-size: 14.5px;
        color: rgba(255, 255, 255, 0.55);
        transition: color 0.15s ease;
    }

    .jc-sidebar-pro__nav li:hover > a {
        background: rgba(255, 255, 255, 0.06);
        color: #ffffff;
    }

    .jc-sidebar-pro__nav li:hover > a i {
        color: #ffffff;
    }

    .jc-sidebar-pro__nav li.active > a {
        background: rgba(243, 208, 21, 0.12);
        color: #ffffff;
        font-weight: 600;
    }

    .jc-sidebar-pro__nav li.active > a i {
        color: #F3D015;
    }

    .jc-sidebar-pro__nav li.active > a::before {
        content: '';
        position: absolute;
        left: -16px;
        top: 6px;
        bottom: 6px;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: #F3D015;
    }

    .jc-sidebar-pro__footer {
        flex-shrink: 0;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding: 14px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(0, 0, 0, 0.12);
    }

    .jc-sidebar-pro__user {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        flex: 1 1 auto;
    }

    .jc-sidebar-pro__user img {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
        border: 1px solid rgba(255, 255, 255, 0.15);
    }

    .jc-sidebar-pro__user-meta {
        min-width: 0;
    }

    .jc-sidebar-pro__user-name {
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .jc-sidebar-pro__user-role {
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #F3D015;
        margin: 0;
    }

    .jc-sidebar-pro__logout {
        flex-shrink: 0;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: transparent;
        color: rgba(255, 255, 255, 0.6);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        transition: all 0.15s ease;
    }

    .jc-sidebar-pro__logout:hover {
        background: #EF4444;
        border-color: #EF4444;
        color: #ffffff;
    }
</style>

<aside>
    <div class="jc-sidebar jc-sidebar-pro">
        <div class="jc-sidebar-pro__brand">
            <a href="{{ route('gc.dashboard') }}" class="logo">
                <img src="/dashboard_assets/images/logo.png" alt="Logo">
            </a>
            <a href="javascript:void(0)" class="close-sidebar-btn" style="display: none;">
                <i class="fa-solid fa-xmark"></i>
            </a>
        </div>

        <nav class="jc-sidebar-pro__nav">
            <div class="jc-sidebar-pro__section">
                <div class="jc-sidebar-pro__section-label">Overview</div>
                <ul>
                    <li class="{{ request()->routeIs('gc.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('gc.dashboard') }}">
                            <i class="fa-solid fa-chart-bar"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="jc-sidebar-pro__section">
                <div class="jc-sidebar-pro__section-label">Projects</div>
                <ul>
                    <li class="{{ request()->routeIs('gc.projects.index') || request()->routeIs('gc.projects.show') ? 'active' : '' }}">
                        <a href="{{ route('gc.projects.index') }}">
                            <i class="fa-solid fa-briefcase"></i>
                            <span>Projects</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('progress-photos.*') ? 'active' : '' }}">
                        <a href="{{ route('progress-photos.index') }}">
                            <i class="fa-solid fa-camera"></i>
                            <span>Progress Photos</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.projects.create') ? 'active' : '' }}">
                        <a href="{{ route('gc.projects.create') }}">
                            <i class="fa-solid fa-plus-circle"></i>
                            <span>Add New Project</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="jc-sidebar-pro__section">
                <div class="jc-sidebar-pro__section-label">Finance</div>
                <ul>
                    <li class="{{ request()->routeIs('gc.aop.*') ? 'active' : '' }}">
                        <a href="{{ route('gc.aop.index') }}">
                            <i class="fa-solid fa-money-bill-wave"></i>
                            <span>Application of Payments</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.change-orders.*') ? 'active' : '' }}">
                        <a href="{{ route('gc.change-orders.index') }}">
                            <i class="fa-solid fa-circle-question"></i>
                            <span>Change Order Approvals</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="jc-sidebar-pro__section">
                <div class="jc-sidebar-pro__section-label">Documents &amp; Compliance</div>
                <ul>
                    <li class="{{ request()->routeIs('gc.rfis.*') ? 'active' : '' }}">
                        <a href="{{ route('gc.rfis.index') }}">
                            <i class="fa-solid fa-circle-info"></i>
                            <span>RFIs</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.submittals.*') ? 'active' : '' }}">
                        <a href="{{ route('gc.submittals.index') }}">
                            <i class="fa-solid fa-stamp"></i>
                            <span>Submittals</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.drawing-documents.*') ? 'active' : '' }}">
                        <a href="{{ route('gc.drawing-documents.index') }}">
                            <i class="fa-solid fa-file-lines"></i>
                            <span>Drawing Documents</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.compliance.*') ? 'active' : '' }}">
                        <a href="{{ route('gc.compliance.index') }}">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Compliance</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="jc-sidebar-pro__section">
                <div class="jc-sidebar-pro__section-label">Administration</div>
                <ul>
                    <li class="{{ request()->routeIs('gc.users.index') ? 'active' : '' }}">
                        <a href="{{ route('gc.users.index') }}">
                            <i class="fa-solid fa-users"></i>
                            <span>All Users</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.users.create') ? 'active' : '' }}">
                        <a href="{{ route('gc.users.create') }}">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>Add New User</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.roles.index') ? 'active' : '' }}">
                        <a href="{{ route('gc.roles.index') }}">
                            <i class="fa-solid fa-user-tag"></i>
                            <span>Roles &amp; Permissions</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('gc.settings.email-signature.edit') ? 'active' : '' }}">
                        <a href="{{ route('gc.settings.email-signature.edit') }}">
                            <i class="fa-solid fa-signature"></i>
                            <span>Email Signature</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="jc-sidebar-pro__footer">
            <div class="jc-sidebar-pro__user">
                <img src="{{ auth()->user()->profile_photo_url }}" alt="User Profile" style="object-fit: cover;">
                <div class="jc-sidebar-pro__user-meta">
                    <p class="jc-sidebar-pro__user-name" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</p>
                    <p class="jc-sidebar-pro__user-role">{{ auth()->user()->type }}</p>
                </div>
            </div>

            <form id="sidebar-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
            </form>
            <button type="button" class="jc-sidebar-pro__logout" title="Log out"
                onclick="document.getElementById('sidebar-logout-form').submit();">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </button>
        </div>
    </div>
</aside>
