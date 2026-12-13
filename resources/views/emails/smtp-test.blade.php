<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tes Pengaturan Email | {{ $fromName }}</title>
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
                                        {{ $fromName }}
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
                                Uji Pengiriman Email
                            </div>

                            <h1 style="margin:0 0 10px 0; font-size:20px; font-weight:700; color:#0f172a; letter-spacing:-0.02em; line-height:1.25;">
                                Koneksi email sudah aktif.
                            </h1>

                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.6; color:#64748b;">
                                Halo, ini adalah email uji coba dari <strong style="color:#0f172a;">{{ $fromName }}</strong>. Karena pesan ini sudah diterima di kotak masuk Anda, pengiriman OTP registrasi dan reset sandi sudah berjalan normal.
                            </p>

                            {{-- Ringkasan Koneksi --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #cbd5e1; background-color:#fafbfc; margin-bottom:18px;">
                                <tr>
                                    <td style="padding:10px 14px; font-size:12px; color:#64748b; border-bottom:1px solid #e2e8f0; width:36%;">Driver</td>
                                    <td style="padding:10px 14px; font-size:12px; font-weight:600; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ $driverLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; font-size:12px; color:#64748b; border-bottom:1px solid #e2e8f0;">Tujuan</td>
                                    <td style="padding:10px 14px; font-size:12px; font-weight:600; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ $testEmail }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 14px; font-size:12px; color:#64748b;">Waktu Uji</td>
                                    <td style="padding:10px 14px; font-size:12px; font-weight:600; color:#0f172a;">{{ $testedAt }}</td>
                                </tr>
                            </table>

                            <p style="margin:0; font-size:12px; line-height:1.55; color:#64748b;">
                                Pesan ini dikirim otomatis dari menu Pengaturan SMTP Email. Anda tidak perlu membalas email ini.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:14px 24px; border-top:1px solid #cbd5e1; background-color:#fafbfc; font-size:12px; color:#64748b;">
                            &copy; {{ date('Y') }} {{ $fromName }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
