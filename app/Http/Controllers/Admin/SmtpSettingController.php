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
            'mailer' => ['required', 'in:smtp,appscript,log'],
            'host' => ['required_if:mailer,smtp', 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'port' => ['required_if:mailer,smtp', 'nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required_if:mailer,smtp', 'nullable', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['nullable', 'boolean'],
            'appscript_url' => ['required_if:mailer,appscript', 'nullable', 'url', 'max:500', 'starts_with:https://script.google.com/'],
            'appscript_token' => ['nullable', 'string', 'max:255'],
            'clear_appscript_token' => ['nullable', 'boolean'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ], [
            'host.required_if' => 'Host SMTP wajib diisi saat menggunakan driver SMTP.',
            'host.regex' => 'Format host SMTP tidak valid (gunakan hostname atau alamat IP yang sah).',
            'port.required_if' => 'Port SMTP wajib diisi saat menggunakan driver SMTP.',
            'appscript_url.required_if' => 'Web App URL Google Apps Script wajib diisi.',
            'appscript_url.url' => 'Format Web App URL tidak valid.',
            'appscript_url.starts_with' => 'Web App URL harus berasal dari https://script.google.com/.',
            'from_address.required' => 'Email pengirim wajib diisi.',
            'from_address.email' => 'Format email pengirim tidak valid.',
            'from_name.required' => 'Nama pengirim wajib diisi.',
        ]);

        $existing = $this->mailConfig->getDecryptedSettings();
        $cleanHost = $this->stripHeaderControls((string) ($data['host'] ?? ($existing['host'] ?? 'smtp.gmail.com')));
        if ($data['mailer'] === 'smtp' && $this->isForbiddenSmtpHost($cleanHost)) {
            return back()
                ->withInput($request->except(['password', 'appscript_token']))
                ->withErrors(['host' => 'Host SMTP tidak diizinkan (alamat metadata/link-local diblokir).']);
        }

        $passwordEncrypted = $existing['password_encrypted'] ?? null;
        if ($request->boolean('clear_password')) {
            $passwordEncrypted = null;
        } elseif (! empty($data['password'])) {
            $passwordEncrypted = Crypt::encryptString($data['password']);
        }

        $appscriptTokenEncrypted = $existing['appscript_token_encrypted'] ?? null;
        if ($request->boolean('clear_appscript_token')) {
            $appscriptTokenEncrypted = null;
        } elseif (! empty($data['appscript_token'])) {
            $appscriptTokenEncrypted = Crypt::encryptString(trim((string) $data['appscript_token']));
        }

        $appscriptUrl = $this->stripHeaderControls((string) ($data['appscript_url'] ?? ($existing['appscript_url'] ?? '')));

        $payload = [
            'enabled' => $request->boolean('enabled'),
            'mailer' => $data['mailer'],
            'host' => $cleanHost !== '' ? $cleanHost : 'smtp.gmail.com',
            'port' => (int) ($data['port'] ?? ($existing['port'] ?? 587)),
            'encryption' => (string) ($data['encryption'] ?? ($existing['encryption'] ?? 'tls')),
            'username' => $this->stripHeaderControls((string) ($data['username'] ?? ($existing['username'] ?? ''))),
            'password_encrypted' => $passwordEncrypted,
            'appscript_url' => $appscriptUrl,
            'appscript_token_encrypted' => $appscriptTokenEncrypted,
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

        return back()->with('success', 'Pengaturan pengiriman email berhasil disimpan dan langsung aktif.');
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
        $rawMailer = (string) ($settings['mailer'] ?? 'smtp');
        $targetMailer = in_array($rawMailer, ['smtp', 'appscript', 'log'], true) ? $rawMailer : 'smtp';

        $host = trim((string) ($settings['host'] ?? ''));
        $appscriptUrl = trim((string) ($settings['appscript_url'] ?? config('mail.mailers.appscript.endpoint', '')));
        $appscriptToken = trim((string) ($settings['appscript_token'] ?? config('mail.mailers.appscript.token', '')));

        if ($targetMailer === 'smtp' && ($host === '' || $this->isForbiddenSmtpHost($host))) {
            return back()->with('error', 'Simpan host SMTP yang valid terlebih dahulu sebelum mengirim email tes.');
        }

        if ($targetMailer === 'appscript') {
            if (! str_starts_with($appscriptUrl, 'https://script.google.com/')) {
                return back()->with('error', 'Simpan Web App URL Google Apps Script yang valid terlebih dahulu sebelum mengirim email tes.');
            }
            if ($appscriptToken === '') {
                return back()->with('error', 'Simpan Secret Token Google Apps Script terlebih dahulu sebelum mengirim email tes.');
            }
        }

        try {
            $this->mailConfig->applyRuntimeConfig(true);

            $fromName = $this->stripHeaderControls((string) ($settings['from_name'] ?? 'Lacak.app')) ?: 'Lacak.app';
            $driverLabel = match ($targetMailer) {
                'appscript' => 'Google Apps Script (HTTPS Port 443)',
                'log' => 'Log File (Simulasi)',
                default => 'SMTP Server ('.$host.':'.($settings['port'] ?? 587).')',
            };
            $testedAt = now()->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB';

            Mail::mailer($targetMailer)->send('emails.smtp-test', [
                'fromName' => $fromName,
                'driverLabel' => $driverLabel,
                'testEmail' => $data['test_email'],
                'testedAt' => $testedAt,
            ], function ($message) use ($data, $fromName): void {
                $message->to($data['test_email'])
                    ->subject("Tes Pengaturan Email | {$fromName}");
            });

            $note = match ($targetMailer) {
                'log' => 'Mode mailer saat ini "log" (simulasi tercatat di storage/logs/laravel.log).',
                'appscript' => 'Email tes berhasil dikirim melalui Google Apps Script (HTTPS port 443) ke '.$data['test_email'].'. Cek Inbox Gmail Anda.',
                default => 'Email tes berhasil dikirim ke '.$data['test_email'].'. Cek kotak masuk atau folder spam.',
            };

            return back()->with('success', $note);
        } catch (\Throwable $e) {
            Log::warning('SMTP test delivery failed', [
                'mailer' => $targetMailer,
                'host' => $targetMailer === 'appscript' ? 'script.google.com' : $host,
                'port' => $targetMailer === 'appscript' ? 443 : ($settings['port'] ?? null),
                'error' => $e->getMessage(),
            ]);

            $errorMsg = $targetMailer === 'appscript'
                ? 'Gagal mengirim email via Google Apps Script. Pastikan Web App URL benar, Token cocok, dan sudah di-deploy dengan akses "Anyone" (rincian di log server).'
                : 'Gagal mengirim email tes. Periksa kembali host, port, enkripsi, dan kredensial SMTP Anda (rincian tercatat di log server).';

            return back()->with('error', $errorMsg);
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
