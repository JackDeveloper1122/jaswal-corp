<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Jaswal Corp</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #ececec; font-family: Inter, 'Segoe UI', Arial, sans-serif; color: #475569; }
        main { background: #fff; border-radius: 14px; padding: 40px; margin: 20px; max-width: 440px; text-align: center; box-shadow: 0 4px 24px rgba(13, 27, 68, .08); }
        img { height: 84px; margin-bottom: 20px; }
        h1 { margin: 0 0 10px; font-size: 1.4rem; color: #001867; }
        p { margin: 0 0 26px; line-height: 1.6; }
        a { display: inline-block; background: #001867; color: #fff; text-decoration: none; font-weight: 600; padding: 12px 26px; border-radius: 8px; }
    </style>
</head>
<body>
    <main>
        <img src="/dashboard_assets/images/logo.png" alt="Jaswal Corp">
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <a href="/">Go to my dashboard</a>
    </main>
</body>
</html>
