<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Jaswal Corp | Login</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="icon" href="{{ asset('dashboard_assets/images/logo.png') }}" type="image/x-icon" sizes="16x16" />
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

    <div id="login-loader" role="status" aria-live="polite">
        <div class="loader-ring"></div>
        <span class="loader-text">Signing you in…</span>
    </div>

    <div class="auth-wrapper">

        <div class="auth-left">
            <img src="{{ asset('dashboard_assets/images/authbanner.jpg') }}" alt="Jaswal Corp Portal Login" />
        </div>

        <div class="auth-right">

            <img src="{{ asset('dashboard_assets/images/logo.png') }}" alt="Jaswal Corp" class="auth-logo" />

            <h1 class="auth-subheading">Nice to have you back!</h1>
            <h1 class="auth-heading">Sign In to Jaswal Corp.</h1>
            @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif
            <form method="POST" action="{{ route('login') }}" id="login-form">
                @csrf

                <label class="auth-label" for="email">Email/Phone Number</label>
                <div class="auth-input-wrap">
                    <input type="text" id="email" name="email"
                        class="auth-input @error('email') is-invalid @enderror" placeholder="Email or phone number"
                        value="{{ old('email') }}" autocomplete="username" autofocus />
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <label class="auth-label" for="password">Password</label>
                <div class="auth-input-wrap">
                    <input type="password" id="password" name="password"
                        class="auth-input @error('password') is-invalid @enderror" placeholder="Enter password"
                        autocomplete="current-password" />
                    <button type="button" class="pw-toggle" onclick="togglePassword()"
                        aria-label="Toggle password visibility">
                        <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg id="eye-off-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                            <path
                                d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8 a18.45 18.45 0 0 1 5.06-5.94" />
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8 a18.5 18.5 0 0 1-2.16 3.19" />
                            <line x1="1" y1="1" x2="23" y2="23" />
                        </svg>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="auth-meta">
                    <label class="remember-label">
                        <span class="toggle-switch">
                            <input type="checkbox" name="remember" id="remember"
                                {{ old('remember') ? 'checked' : '' }} />
                            <span class="toggle-track"></span>
                        </span>
                        Remember me
                    </label>

                    @if (Route::has('password.request'))
                        <a class="forgot-link" href="{{ route('password.request') }}">Forgot password?</a>
                    @endif
                </div>

                <button type="submit" class="btn-login" id="login-btn">Login</button>

            </form>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
    </script>

    <script>
        function togglePassword() {
            const pw = document.getElementById('password');
            const eyeOn = document.getElementById('eye-icon');
            const eyeOff = document.getElementById('eye-off-icon');
            const hidden = pw.type === 'password';

            pw.type = hidden ? 'text' : 'password';
            eyeOn.style.display = hidden ? 'none' : 'block';
            eyeOff.style.display = hidden ? 'block' : 'none';
        }

        document.getElementById('login-form').addEventListener('submit', function() {
            const loader = document.getElementById('login-loader');
            const btn = document.getElementById('login-btn');

            loader.classList.add('active');
            btn.disabled = true;
            btn.textContent = 'Signing in…';
        });
    </script>

</body>

</html>
