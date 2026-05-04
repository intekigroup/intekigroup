<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="font-family: Inter, Arial, sans-serif; background:#f8fafc; margin:0; padding:24px;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:560px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px;">
        <tr>
            <td style="padding:20px 28px; border-bottom:1px solid #e2e8f0; color:#0f172a;">
                <strong style="font-size:16px;">{{ config('app.name') }}</strong>
                <div style="color:#64748b; font-size:11px;">Notification · {{ $type }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;">
                <h2 style="margin:0 0 8px; font-size:16px; color:#0f172a;">{{ $title }}</h2>
                @if ($body)
                    <p style="font-size:14px; color:#334155; white-space:pre-wrap; margin:0 0 16px;">{{ $body }}</p>
                @endif
                @if ($link)
                    <a href="{{ $link }}" style="display:inline-block; padding:8px 14px; background:#1a3fe6; color:#fff; border-radius:6px; text-decoration:none; font-size:13px;">Open</a>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:14px 28px; border-top:1px solid #e2e8f0; color:#64748b; font-size:11px;">
                Update notification preferences in {{ config('app.name') }} → Notifications → Preferences.
            </td>
        </tr>
    </table>
</body>
</html>
