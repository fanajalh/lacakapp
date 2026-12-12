<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode OTP Lacak.app</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f8fafc; padding:24px; color:#0f172a;">
    <div style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:12px; padding:28px; border:1px solid #e2e8f0;">
        <h2 style="margin-top:0; color:#e11d48;">Lacak.app — BKK &amp; Tracer Study SMK</h2>
        <p>Halo <strong>{{ $userName }}</strong>,</p>
        <p>
            @if($context === 'verify')
                Terima kasih telah mendaftar di Lacak.app. Gunakan kode OTP berikut untuk mengaktifkan akun Anda:
            @else
                Kami menerima permintaan reset kata sandi untuk akun Anda. Gunakan kode OTP berikut untuk melanjutkan:
            @endif
        </p>
        <div style="margin:24px 0; padding:16px; background:#fff1f2; border:1px dashed #fb7185; border-radius:10px; text-align:center;">
            <span style="font-size:32px; font-weight:700; letter-spacing:8px; color:#be123c;">{{ $otpCode }}</span>
        </div>
        <p style="font-size:13px; color:#64748b;">Kode ini berlaku selama <strong>5 menit</strong>. Jangan bagikan kode ini kepada siapa pun.</p>
    </div>
</body>
</html>
