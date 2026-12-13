<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSetting extends Model
{
    public const KEY_PRIVACY = 'privacy_policy';

    public const KEY_TERMS = 'terms_conditions';

    public const KEY_SMTP = 'smtp_settings';

    protected $fillable = [
        'key',
        'title',
        'content',
        'updated_by',
    ];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, array{title: string, content: string}>
     */
    public static function defaults(): array
    {
        return [
            self::KEY_PRIVACY => [
                'title' => 'Kebijakan Privasi',
                'content' => "1. Data yang Kami Kumpulkan\nLacak.app mencatat data yang Anda masukkan saat mendaftar akun alumni, mengisi profil, melaporkan Tracer Study, melamar lowongan BKK, dan mendaftar kegiatan Job Fair.\n\n2. Penggunaan Data\nData digunakan oleh Admin BKK sekolah dan pengelola pusat untuk rekap keterserapan lulusan, penyaluran kerja ke perusahaan mitra, serta pencatatan kehadiran kegiatan BKK.\n\n3. Keamanan Penyimpanan\nBerkas CV dan resume disimpan pada ruang penyimpanan privat dan hanya dapat diakses pihak yang berwenang.",
            ],
            self::KEY_TERMS => [
                'title' => 'Syarat dan Ketentuan',
                'content' => "1. Ketentuan Umum\nDengan mendaftar dan menggunakan layanan Lacak.app, pengguna menyetujui aturan penggunaan portal BKK dan Tracer Study ini.\n\n2. Keaslian Data\nPengguna wajib menggunakan identitas asli sesuai data sekolah. Pemalsuan berkas atau data dapat berakibat penonaktifan akun.\n\n3. Layanan BKK\nLowongan kerja dan Job Fair resmi di Lacak.app tidak dipungut biaya pendaftaran. Keputusan seleksi sepenuhnya berada di pihak perusahaan mitra.",
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function smtpDefaults(): array
    {
        return [
            'enabled' => false,
            'mailer' => 'smtp',
            'host' => (string) config('mail.mailers.smtp.host', 'smtp.gmail.com'),
            'port' => (int) (config('mail.mailers.smtp.port') ?: 587),
            'encryption' => 'tls',
            'username' => (string) (config('mail.mailers.smtp.username') ?? ''),
            'password_encrypted' => null,
            'appscript_url' => (string) config('mail.mailers.appscript.endpoint', ''),
            'appscript_token_encrypted' => null,
            'from_address' => (string) config('mail.from.address', 'noreply@lacak.app'),
            'from_name' => (string) config('mail.from.name', 'Lacak.app'),
        ];
    }
}
