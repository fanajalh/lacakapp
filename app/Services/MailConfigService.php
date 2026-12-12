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

        $mailer = ($settings['mailer'] ?? 'smtp') === 'log' ? 'log' : 'smtp';
        $port = (int) ($settings['port'] ?? 587);
        $encryption = (string) ($settings['encryption'] ?? 'tls');
        $scheme = match ($encryption) {
            'ssl' => 'smtps',
            default => 'smtp',
        };

        $fromAddress = trim((string) ($settings['from_address'] ?? '')) ?: 'noreply@lacak.app';
        $fromName = trim((string) ($settings['from_name'] ?? '')) ?: 'Lacak.app';

        config([
            'mail.default' => $mailer,
            'mail.mailers.smtp.host' => trim((string) ($settings['host'] ?? '')),
            'mail.mailers.smtp.port' => $port > 0 ? $port : 587,
            'mail.mailers.smtp.scheme' => $scheme,
            'mail.mailers.smtp.username' => ($settings['username'] ?? '') !== '' ? $settings['username'] : null,
            'mail.mailers.smtp.password' => ($settings['password'] ?? '') !== '' ? $settings['password'] : null,
            'mail.from.address' => $fromAddress,
            'mail.from.name' => $fromName,
        ]);

        if (app()->resolved('mail.manager')) {
            app('mail.manager')->forgetMailers();
            Mail::alwaysFrom($fromAddress, $fromName);
        }
    }
}
