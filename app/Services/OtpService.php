<?php

namespace App\Services;

use App\Mail\OtpNotificationMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class OtpService
{
    public const MAX_VERIFY_ATTEMPTS = 5;

    public function send(User $user, string $context = 'verify'): string
    {
        OtpCode::where('user_id', $user->id)
            ->where('context', $context)
            ->delete();

        RateLimiter::clear($this->attemptKey($user, $context));

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'context' => $context,
            'expires_at' => now()->addMinutes(5),
        ]);

        app(MailConfigService::class)->applyRuntimeConfig();

        Mail::to($user->email)->queue(new OtpNotificationMail($code, $user->name, $context));

        return $code;
    }

    public function verify(User $user, string $code, string $context = 'verify'): bool
    {
        $attemptKey = $this->attemptKey($user, $context);

        if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_VERIFY_ATTEMPTS)) {
            $this->invalidateActiveOtps($user, $context);

            return false;
        }

        $record = OtpCode::where('user_id', $user->id)
            ->where('context', $context)
            ->where('expires_at', '>=', now())
            ->latest('id')
            ->first();

        if (! $record || ! hash_equals((string) $record->code, (string) $code)) {
            RateLimiter::hit($attemptKey, 300);

            if (RateLimiter::tooManyAttempts($attemptKey, self::MAX_VERIFY_ATTEMPTS)) {
                $this->invalidateActiveOtps($user, $context);
            }

            return false;
        }

        $record->delete();
        RateLimiter::clear($attemptKey);

        return true;
    }

    protected function invalidateActiveOtps(User $user, string $context): void
    {
        OtpCode::where('user_id', $user->id)
            ->where('context', $context)
            ->delete();
    }

    protected function attemptKey(User $user, string $context): string
    {
        return "otp_verify_attempts:{$context}:{$user->id}";
    }
}
