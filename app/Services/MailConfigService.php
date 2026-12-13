<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class MailConfigService
{
    public function __construct(protected DashboardCacheService $dashboardCache) {}

    /**
     * @return array<string, mixed>
     */
    public function getDecryptedSettings(): array
    {
        $settings = $this->dashboardCache->getSmtpConfig();
        $encrypted = $settings['password_encrypted'] ?? null;
        $decrypted = '';

        if (is_string($encrypted) && $encrypted !== '') {
            try {
                $decrypted = Crypt::decryptString($encrypted);
            } catch (\Throwable) {
                $decrypted = '';
            }
        }

        $settings['password'] = $decrypted;
        $settings['has_password'] = $decrypted !== '';

        $encryptedToken = $settings['appscript_token_encrypted'] ?? null;
        $decryptedToken = '';
        if (is_string($encryptedToken) && $encryptedToken !== '') {
            try {
                $decryptedToken = Crypt::decryptString($encryptedToken);
            } catch (\Throwable) {
                $decryptedToken = '';
            }
        }
        $settings['appscript_token'] = $decryptedToken;
        $settings['has_appscript_token'] = $decryptedToken !== '';

        return $settings;
    }

    public function applyRuntimeConfig(bool $force = false): void
    {
        if (! $force && app()->runningUnitTests()) {
            return;
        }

        $settings = $this->getDecryptedSettings();
        $enabled = (bool) ($settings['enabled'] ?? false);

        if (! $enabled && ! $force) {
            return;
        }

        $rawMailer = (string) ($settings['mailer'] ?? 'smtp');
        $mailer = in_array($rawMailer, ['smtp', 'appscript', 'log'], true) ? $rawMailer : 'smtp';
        $port = (int) ($settings['port'] ?? 587);
        $encryption = (string) ($settings['encryption'] ?? 'tls');
        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            default => 'smtp',
        };

        $fromAddress = trim((string) ($settings['from_address'] ?? '')) ?: 'noreply@lacak.app';
        $fromName = trim((string) ($settings['from_name'] ?? '')) ?: 'Lacak.app';

        $appscriptUrl = trim((string) ($settings['appscript_url'] ?? ''));
        $appscriptToken = trim((string) ($settings['appscript_token'] ?? ''));

        config([
            'mail.default' => $mailer,
            'mail.mailers.smtp.host' => trim((string) ($settings['host'] ?? '')),
            'mail.mailers.smtp.port' => $port > 0 ? $port : 587,
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.username' => ($settings['username'] ?? '') !== '' ? $settings['username'] : null,
            'mail.mailers.smtp.password' => ($settings['password'] ?? '') !== '' ? $settings['password'] : null,
            'mail.mailers.appscript.endpoint' => $appscriptUrl !== '' ? $appscriptUrl : (string) config('mail.mailers.appscript.endpoint', ''),
            'mail.mailers.appscript.token' => $appscriptToken !== '' ? $appscriptToken : (string) config('mail.mailers.appscript.token', ''),
            'mail.from.address' => $fromAddress,
            'mail.from.name' => $fromName,
        ]);

        if (app()->resolved('mail.manager')) {
            app('mail.manager')->forgetMailers();
            Mail::alwaysFrom($fromAddress, $fromName);
        }
    }
}
