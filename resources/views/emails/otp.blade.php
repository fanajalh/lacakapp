<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP | Lacak.app</title>
</head>
<body style="margin:0; padding:0; background-color:#fafbfc; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fafbfc; padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px; background-color:#ffffff; border:1px solid #cbd5e1;">
                    {{-- 6-color hairline bar khas Lacak.app --}}
                    <tr>
                        <td style="padding:0; font-size:0; line-height:0;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td width="16.66%" height="4" style="background-color:#cbd5e1;"></td>
                                    <td width="16.66%" height="4" style="background-color:#0084f4;"></td>
                                    <td width="16.66%" height="4" style="background-color:#f472b6;"></td>
                                    <td width="16.66%" height="4" style="background-color:#a78bfa;"></td>
                                    <td width="16.66%" height="4" style="background-color:#16a34a;"></td>
                                    <td width="16.70%" height="4" style="background-color:#fbbf24;"></td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Header --}}
                    <tr>
                        <td style="padding:18px 24px; border-bottom:1px solid #cbd5e1; background-color:#ffffff;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="font-size:16px; font-weight:700; color:#0f172a; letter-spacing:-0.01em;">
                                        Lacak.app
                                    </td>
                                    <td align="right" style="font-size:12px; color:#64748b;">
                                        Portal BKK &amp; Tracer Study SMK
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:24px;">
                            <div style="display:inline-block; background-color:#f2f6fb; border:1px solid #cbd5e1; padding:4px 10px; font-size:12px; font-weight:700; color:#0084f4; margin-bottom:14px;">
                                {{ $context === 'verify' ? 'Verifikasi Akun' : 'Reset Kata Sandi' }}
                            </div>

                            <h1 style="margin:0 0 10px 0; font-size:20px; font-weight:700; color:#0f172a; letter-spacing:-0.02em; line-height:1.25;">
                                Kode OTP Anda
                            </h1>

                            <p style="margin:0 0 18px 0; font-size:14px; line-height:1.6; color:#64748b;">
                                Halo <strong style="color:#0f172a;">{{ $userName }}</strong>,
                                @if($context === 'verify')
                                    gunakan kode OTP di bawah ini untuk mengaktifkan akun Lacak.app Anda:
                                @else
                                    gunakan kode OTP di bawah ini untuk melanjutkan reset kata sandi akun Anda:
                                @endif
                            </p>

                            {{-- Kotak OTP --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #cbd5e1; background-color:#f2f6fb; margin-bottom:18px;">
                                <tr>
                                    <td align="center" style="padding:18px 16px;">
                                        <span style="font-size:28px; font-weight:700; letter-spacing:3px; color:#0f172a; font-variant-numeric:tabular-nums;">{{ $otpCode }}</span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px 0; font-size:13px; line-height:1.55; color:#0f172a;">
                                Berlaku selama <strong>5 menit</strong>. Jangan bagikan kode ini kepada siapa pun.
                            </p>
                            <p style="margin:0; font-size:12px; line-height:1.55; color:#64748b;">
                                Abaikan email ini jika Anda tidak merasa melakukan permintaan tersebut.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:14px 24px; border-top:1px solid #cbd5e1; background-color:#fafbfc; font-size:12px; color:#64748b;">
                            &copy; {{ date('Y') }} Lacak.app &middot; Portal BKK &amp; Tracer Study SMK
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
