<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\MailConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class SmtpSettingController extends Controller
{
    public function __construct(protected MailConfigService $mailConfig) {}

    public function edit(): View
    {
        $smtp = $this->mailConfig->getDecryptedSettings();

        return view('admin.smtp.edit', compact('smtp'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'mailer' => ['required', 'in:smtp,log'],
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['nullable', 'boolean'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ], [
            'host.required' => 'Host SMTP wajib diisi.',
            'host.regex' => 'Format host SMTP tidak valid (gunakan hostname atau alamat IP yang sah).',
            'port.required' => 'Port SMTP wajib diisi.',
            'from_address.required' => 'Email pengirim wajib diisi.',
            'from_address.email' => 'Format email pengirim tidak valid.',
            'from_name.required' => 'Nama pengirim wajib diisi.',
        ]);

        $cleanHost = $this->stripHeaderControls($data['host']);
        if ($this->isForbiddenSmtpHost($cleanHost)) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['host' => 'Host SMTP tidak diizinkan (alamat metadata/link-local diblokir).']);
        }

        $existing = $this->mailConfig->getDecryptedSettings();
        $passwordEncrypted = $existing['password_encrypted'] ?? null;

        if ($request->boolean('clear_password')) {
            $passwordEncrypted = null;
        } elseif (! empty($data['password'])) {
            $passwordEncrypted = Crypt::encryptString($data['password']);
        }

        $payload = [
            'enabled' => $request->boolean('enabled'),
            'mailer' => $data['mailer'],
            'host' => $cleanHost,
            'port' => (int) $data['port'],
            'encryption' => $data['encryption'],
            'username' => $this->stripHeaderControls((string) ($data['username'] ?? '')),
            'password_encrypted' => $passwordEncrypted,
            'from_address' => $this->stripHeaderControls($data['from_address']),
            'from_name' => $this->stripHeaderControls($data['from_name']),
        ];

        SiteSetting::updateOrCreate(
            ['key' => SiteSetting::KEY_SMTP],
            [
                'title' => 'Pengaturan SMTP Email',
                'content' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_by' => $request->user()->id,
            ]
        );

        $this->mailConfig->applyRuntimeConfig();

        return back()->with('success', 'Pengaturan SMTP email berhasil disimpan dan langsung aktif.');
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ], [
            'test_email.required' => 'Masukkan alamat email tujuan tes.',
            'test_email.email' => 'Format email tujuan tidak valid.',
        ]);

        $settings = $this->mailConfig->getDecryptedSettings();
        $host = trim((string) ($settings['host'] ?? ''));
        if ($host === '' || $this->isForbiddenSmtpHost($host)) {
            return back()->with('error', 'Simpan host SMTP yang valid terlebih dahulu sebelum mengirim email tes.');
        }

        try {
            $this->mailConfig->applyRuntimeConfig(true);

            $targetMailer = ($settings['mailer'] ?? 'smtp') === 'log' ? 'log' : 'smtp';
            $fromName = $this->stripHeaderControls((string) ($settings['from_name'] ?? 'Lacak.app')) ?: 'Lacak.app';

            Mail::mailer($targetMailer)->raw(
                "Halo,\n\nIni adalah email uji coba dari pengaturan SMTP {$fromName}.\nJika email ini masuk, konfigurasi SMTP Anda sudah berjalan normal.\n\nWaktu uji: ".now()->format('d M Y H:i:s'),
                function ($message) use ($data, $fromName): void {
                    $message->to($data['test_email'])
                        ->subject("Tes Pengaturan SMTP | {$fromName}");
                }
            );

            $note = $targetMailer === 'log'
                ? 'Mode mailer saat ini "log" (simulasi tercatat di storage/logs/laravel.log).'
                : 'Email tes berhasil dikirim ke '.$data['test_email'].'. Silakan cek kotak masuk atau folder spam.';

            return back()->with('success', $note);
        } catch (\Throwable $e) {
            Log::warning('SMTP test delivery failed', [
                'host' => $host,
                'port' => $settings['port'] ?? null,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Gagal mengirim email tes. Periksa kembali host, port, enkripsi, dan kredensial SMTP Anda (rincian tercatat di log server).');
        }
    }

    protected function stripHeaderControls(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\x00-\x1F\x7F]+/', '', $value));
    }

    protected function isForbiddenSmtpHost(string $host): bool
    {
        $lower = strtolower($host);
        if (in_array($lower, ['0.0.0.0', 'metadata.google.internal', 'metadata.goog'], true)) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            // Blokir link-local / cloud metadata (169.254.0.0/16) & unspecified
            if (str_starts_with($host, '169.254.') || str_starts_with($host, '0.')) {
                return true;
            }
        }

        return false;
    }
}
