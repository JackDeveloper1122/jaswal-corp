<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Jaswal Corp | Set Your Password</title>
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
    <style>
        .invite-compliance-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 20px;
        }
        .invite-compliance-box h6 {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #334155;
            margin-bottom: 8px;
        }
        .invite-compliance-box ul {
            margin: 0;
            padding-left: 1.1rem;
            font-size: 0.85rem;
            color: #475569;
        }
        .invite-welcome-text {
            font-size: 0.92rem;
            color: #64748b;
            margin-bottom: 1.25rem;
        }
    </style>
</head>

<body>

    <div class="auth-wrapper">

        <div class="auth-left">
            <img src="{{ asset('dashboard_assets/images/authbanner.jpg') }}" alt="Jaswal Corp Portal" />
        </div>

        <div class="auth-right">

            <img src="{{ asset('dashboard_assets/images/logo.png') }}" alt="Jaswal Corp" class="auth-logo" />

            <h1 class="auth-subheading">Welcome, {{ $user->name }}</h1>
            <h1 class="auth-heading">Set Your Password</h1>
            <p class="invite-welcome-text">
                Your GC added you as a Sub-Contractor on Jaswal Corp. Set a password below to activate your account
                and get started.
            </p>

            @if ($complianceDocs->isNotEmpty())
                <div class="invite-compliance-box">
                    <h6><i class="fa-solid fa-file-circle-check me-1"></i> Required Compliance Documents</h6>
                    <ul>
                        @foreach ($complianceDocs as $doc)
                            <li>{{ $doc->name }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('invite.store', $token) }}" id="invite-form">
                @csrf

                <label class="auth-label" for="password">New Password</label>
                <div class="auth-input-wrap">
                    <input type="password" id="password" name="password"
                        class="auth-input @error('password') is-invalid @enderror" placeholder="Min. 8 characters"
                        autocomplete="new-password" required />
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <label class="auth-label" for="password_confirmation">Confirm Password</label>
                <div class="auth-input-wrap">
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        class="auth-input" placeholder="Re-enter password" autocomplete="new-password" required />
                </div>

                <button type="submit" class="btn-login">Set Password &amp; Continue</button>

            </form>
        </div>

    </div>

</body>

</html>
