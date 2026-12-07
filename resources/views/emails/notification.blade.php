<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $title }}</title>
</head>
<body style="margin:0; padding:0; background-color:#eef1f8; font-family:Arial, Helvetica, sans-serif;">

    <!-- Preheader (hidden inbox preview text) -->
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:#eef1f8;">
        {{ $body }}
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef1f8;">
        <tr>
            <td align="center" style="padding:40px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 24px rgba(13,27,68,0.08);">

                    <!-- Header / Branding -->
                    <tr>
                        <td align="center" style="background-color:#001867; padding:48px 24px 44px 24px;">
                            <img src="https://jaswalcorp01.com/dashboard_assets/images/logo.png?v={{ filemtime(public_path('dashboard_assets/images/logo.png')) }}" alt="Jaswal Corp" height="76" style="display:block; height:76px; width:auto; margin:0 auto;">
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:48px 48px 8px 48px;">
                            @php
                                $levelStyles = [
                                    'success' => ['color' => '#16a34a', 'label' => 'Approved'],
                                    'danger' => ['color' => '#dc2626', 'label' => 'Action Needed'],
                                    'warning' => ['color' => '#b45309', 'label' => 'Attention Needed'],
                                    'info' => ['color' => '#2563eb', 'label' => 'Notification'],
                                ];
                                $style = $levelStyles[$level] ?? $levelStyles['info'];
                            @endphp
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding-bottom:14px;">
                                        <span style="display:inline-block; font-size:11px; font-weight:bold; letter-spacing:1.4px; text-transform:uppercase; color:{{ $style['color'] }}; font-family:Arial, Helvetica, sans-serif;">
                                            &#9679;&nbsp; {{ $style['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <h1 style="margin:0 0 16px 0; font-size:24px; line-height:1.35; color:#0d1b44; font-weight:700; letter-spacing:-0.2px; font-family:Arial, Helvetica, sans-serif;">
                                {{ $title }}
                            </h1>

                            <p style="margin:0; font-size:15.5px; line-height:1.7; color:#5b6480; font-family:Arial, Helvetica, sans-serif;">
                                {{ $body }}
                            </p>
                        </td>
                    </tr>

                    <!-- CTA Button -->
                    <tr>
                        <td style="padding:36px 48px 8px 48px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" style="border-radius:9px; background-color:#001867;">
                                        <a href="{{ $url }}" target="_blank" style="display:inline-block; padding:15px 38px; font-size:14px; font-weight:bold; letter-spacing:0.3px; color:#ffffff; text-decoration:none; font-family:Arial, Helvetica, sans-serif;">
                                            View in Jaswal Corp &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:44px 48px 0 48px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-top:1px solid #edf0f7; font-size:0; line-height:0;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:24px 48px 40px 48px;">
                            <p style="margin:0; font-size:12.5px; line-height:1.6; color:#9aa3c7; font-family:Arial, Helvetica, sans-serif;">
                                You're receiving this because an action in Jaswal Corp requires your attention. This is an automated message &mdash; please don't reply directly to this email.
                            </p>
                            @php
                                $emailSignature = \App\Models\SiteSetting::get('email_signature');
                            @endphp
                            @if ($emailSignature)
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:16px; padding-top:16px; border-top:1px solid #edf0f7; width:100%;">
                                    <tr>
                                        <td style="vertical-align:middle; padding-right:16px;">
                                            <table role="presentation" cellpadding="0" cellspacing="0" style="background-color:#001867; border-radius:8px;">
                                                <tr>
                                                    <td style="padding:10px 14px;">
                                                        <img src="https://jaswalcorp01.com/dashboard_assets/images/logo.png?v={{ filemtime(public_path('dashboard_assets/images/logo.png')) }}" alt="{{ \App\Models\SiteSetting::get('company_name', 'Jaswal Corp') }}" height="28" style="display:block; height:28px; width:auto;">
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                        <td style="vertical-align:middle;">
                                            <p style="margin:0; font-size:12.5px; line-height:1.6; color:#5b6480; font-family:Arial, Helvetica, sans-serif;">
                                                {!! nl2br(e($emailSignature)) !!}
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            @endif
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f7f8fc; padding:26px 48px; border-top:1px solid #edf0f7;" align="center">
                            <p style="margin:0 0 4px 0; font-size:12.5px; font-weight:bold; color:#2a3358; font-family:Arial, Helvetica, sans-serif;">
                                Jaswal Corp
                            </p>
                            <p style="margin:0; font-size:11.5px; color:#9aa3c7; font-family:Arial, Helvetica, sans-serif;">
                                Construction Management, Simplified &middot; &copy; {{ date('Y') }} Jaswal Corp. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
