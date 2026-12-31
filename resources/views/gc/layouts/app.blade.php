<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/css/style.css') }}?v={{ filemtime(public_path('dashboard_assets/css/style.css')) }}">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
</head>

<body>
    <div class="jc-dashboard">
        <div class="jc-sidebar-backdrop"></div>
        <div class="jc-wrapper">
            <div class="jc-dashboard-sidebar-wrapper">
                @include('gc.layouts.includes.sidebar')
            </div>
            <div class="jc-dashboard-content-wrapper">
                <div class="jc-top-header">
                    @include('gc.layouts.includes.header')
                </div>
                <main>
                    <div class="jc-dashboard-content">
                        <div class="page-title">
                            <h1> {{ $pageTitle ?? 'Good morning, ' . Auth::user()->name }}</h1>
                            <p>{{ $description ?? '' }}</p>
                        </div>
                        @if (session('link_notice'))
                            <div class="alert alert-info border-0 shadow-sm mb-4" role="alert">{{ session('link_notice') }}</div>
                        @endif
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
        integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
        integrity="sha384-G/EV+4j2dNv+tEPo3++6LCgdCROaejBqfUeNjuKAiuXbjrxilcCdDz6ZAVfHWe1Y" crossorigin="anonymous">
    </script>
    <!-- DataTables JavaScript Scripts -->
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="{{ asset('dashboard_assets/js/notifications.js') }}?v={{ filemtime(public_path('dashboard_assets/js/notifications.js')) }}"></script>
    <script src="{{ asset('dashboard_assets/js/push-subscribe.js') }}?v={{ filemtime(public_path('dashboard_assets/js/push-subscribe.js')) }}"></script>
    <script>
        $(document).ready(function() {
            const $sidebarWrapper = $('.jc-dashboard-sidebar-wrapper');
            const $backdrop = $('.jc-sidebar-backdrop');

            function closeMobileSidebar() {
                $sidebarWrapper.removeClass('jc-sidebar-open');
                $backdrop.removeClass('show');
            }

            function openMobileSidebar() {
                $sidebarWrapper.addClass('jc-sidebar-open');
                $backdrop.addClass('show');
            }

            $('a.close-sidebar-btn').on('click', function(e) {
                e.preventDefault();
                closeMobileSidebar();
            });

            $('button#sidebarToggle').on('click', function() {
                openMobileSidebar();
            });

            $backdrop.on('click', closeMobileSidebar);
        });
    </script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            initFlatpickr();
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) { // Element node
                            const newDateInputs = node.querySelectorAll ? node
                                .querySelectorAll('.datepicker, [data-flatpickr]') : [];
                            if (newDateInputs.length > 0) {
                                flatpickr(newDateInputs, getFlatpickrConfig());
                            }
                        }
                    });
                });
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        });

        function getFlatpickrConfig() {
            return {
                dateFormat: "Y-m-d",
                altInput: true,
                altFormat: "F j, Y",
                allowInput: true,
                minDate: "today",
            };
        }

        function initFlatpickr() {
            flatpickr(".datepicker, [data-flatpickr]", getFlatpickrConfig());
        }
    </script>
    <script>
        function initTomSelect(el) {
            if (el.tomselect || el.classList.contains('no-tomselect') || el.closest('.swal2-container, .dataTables_length')) return;
            new TomSelect(el, {
                plugins: el.multiple ? ['remove_button'] : [],
                create: false,
                dropdownParent: 'body',
                onItemAdd: function() {
                    // Multi-selects keep the dropdown open after a pick —
                    // without this, the text just typed to search stays in
                    // the box instead of clearing, as if still filtering.
                    this.setTextboxValue('');
                    this.refreshOptions(false);
                },
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('select').forEach(function(el) {
                if (!el.closest('.modal')) initTomSelect(el);
            });

            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType !== 1 || node.closest('.modal')) return;
                        if (node.matches && node.matches('select')) initTomSelect(node);
                        if (node.querySelectorAll) node.querySelectorAll('select').forEach(function(el) {
                            if (!el.closest('.modal')) initTomSelect(el);
                        });
                    });
                });
            });

            observer.observe(document.body, { childList: true, subtree: true });
        });

        document.addEventListener('shown.bs.modal', function(e) {
            e.target.querySelectorAll('select').forEach(initTomSelect);
        });
    </script>
</body>

</html>
