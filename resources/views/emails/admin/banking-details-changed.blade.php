<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Banking details changed</title>
</head>
<body style="margin:0; padding:0; background:#f4f6f9; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9; padding:32px 16px;">
<tr>
<td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 24px rgba(8,29,58,0.08);">

    <tr>
        <td style="background:#081d3a; padding:32px 36px;">
            <img src="{{ asset('images/logo-light.png') }}" alt="SpringKleaners" width="77" height="56" style="display:block; width:77px; height:56px; border:0; outline:none; text-decoration:none;">
        </td>
    </tr>

    <tr>
        <td style="padding:36px;">
            <h1 style="margin:0 0 12px; font-size:20px; font-weight:800; color:#081d3a;">The banking details were changed</h1>
            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#4b5563;">
                These details are printed on every quote and invoice, so clients will pay into the new account from now on.
            </p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px; font-size:13.5px; border:1px solid #e8eaf0; border-radius:10px; border-collapse:separate;">
                <tr>
                    <td style="padding:10px 14px; color:#6b7280; font-weight:600; border-bottom:1px solid #e8eaf0;">Detail</td>
                    <td style="padding:10px 14px; color:#6b7280; font-weight:600; border-bottom:1px solid #e8eaf0;">Was</td>
                    <td style="padding:10px 14px; color:#6b7280; font-weight:600; border-bottom:1px solid #e8eaf0;">Now</td>
                </tr>
                @foreach ($changes as $change)
                    <tr>
                        <td style="padding:10px 14px; color:#081d3a; font-weight:600;">{{ $change['label'] }}</td>
                        <td style="padding:10px 14px; color:#6b7280;">{{ $change['old'] !== '' ? $change['old'] : '—' }}</td>
                        <td style="padding:10px 14px; color:#081d3a; font-weight:700;">{{ $change['new'] !== '' ? $change['new'] : '—' }}</td>
                    </tr>
                @endforeach
            </table>

            <p style="margin:0 0 6px; font-size:14px; line-height:1.6; color:#4b5563;">
                Changed by <strong style="color:#081d3a;">{{ $changedBy }}</strong> ({{ $changedByEmail }}) on {{ $changedAt }}@if ($ip) from IP {{ $ip }}@endif.
            </p>
            <p style="margin:16px 0 0; padding:14px 16px; background:#fdecec; border-radius:10px; font-size:13.5px; line-height:1.6; color:#7f1d1d;">
                <strong>Didn't expect this?</strong> Sign in, correct the details under Settings &rarr; Business Details, change that user's password or remove them, and check any quotes and invoices sent since.
            </p>
        </td>
    </tr>

    <tr>
        <td style="padding:20px 36px; border-top:1px solid #e8eaf0; text-align:center;">
            <p style="margin:0; font-size:11.5px; color:#9ca3af;">Sent to every admin of SpringKleaners Admin.</p>
        </td>
    </tr>

</table>
</td>
</tr>
</table>
</body>
</html>
