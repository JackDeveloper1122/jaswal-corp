<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Jaswal Corp | Reset Password</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dashboard_assets/css/auth.css') }}" />
</head>

<body>

    <div id="loader" role="status" aria-live="polite">
        <div class="loader-ring"></div>
        <span class="loader-text">Sending reset link…</span>
    </div>

    <div class="auth-wrapper">

        <div class="auth-left">
            <img src="{{ asset('dashboard_assets/images/auth-bg.png') }}" alt="Construction tools background" />
        </div>

        <div class="auth-right">

            <img src="{{ asset('dashboard_assets/images/logo.png') }}" alt="Jaswal Corp" class="auth-logo" />

            <a href="{{ route('login') }}" class="back-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6" />
                </svg>
                Back to Login
            </a>

            <h1 class="auth-heading">Reset Password</h1>

            <p class="reset-info">
                Enter your email address and we'll send you a link to reset your password.
            </p>

            {{-- Success status --}}
            @if (session('status'))
                <div class="alert alert-success mb-3" role="alert" style="font-size:0.875rem; border-radius:6px;">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" id="reset-form">
                @csrf

                <label class="auth-label" for="email">Email Address</label>
                <div class="auth-input-wrap">
                    <input type="email" id="email" name="email"
                        class="auth-input @error('email') is-invalid @enderror" placeholder="Enter your email"
                        value="{{ old('email') }}" required autocomplete="email" autofocus />
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn-login" id="reset-btn">
                    Send Password Reset Link
                </button>

            </form>

            <p class="signup-row" style="margin-top: 20px;">
                Remembered it?&nbsp;
                <a href="{{ route('login') }}">Sign in</a>
            </p>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
    </script>

    <script>
        document.getElementById('reset-form').addEventListener('submit', function() {
            const loader = document.getElementById('loader');
            const btn = document.getElementById('reset-btn');
            loader.classList.add('active');
            btn.disabled = true;
            btn.textContent = 'Sending…';
        });
    </script>

</body>

</html>
