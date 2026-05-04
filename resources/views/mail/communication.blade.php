<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $brandName }}</title>
</head>
<body style="font-family: Inter, Arial, sans-serif; background:#f8fafc; margin:0; padding:24px;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px;">
        <tr>
            <td style="padding:24px 28px; border-bottom:1px solid #e2e8f0;">
                <strong style="color:#0f172a; font-size:16px;">{{ $brandName }}</strong>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px; color:#1e293b; font-size:14px; line-height:1.55; white-space:pre-wrap;">{{ $body }}</td>
        </tr>
        <tr>
            <td style="padding:16px 28px; border-top:1px solid #e2e8f0; color:#64748b; font-size:12px;">
                Sent via Inteki Central OS · automated message — replies go to {{ $brandName }}.
            </td>
        </tr>
    </table>
</body>
</html>
