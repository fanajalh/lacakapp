<?php

namespace App\Services;

use App\Mail\OtpNotificationMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public function send(User $user, string $context = 'verify'): string
    {
        OtpCode::where('user_id', $user->id)
            ->where('context', $context)
            ->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'context' => $context,
            'expires_at' => now()->addMinutes(5),
        ]);

        Mail::to($user->email)->queue(new OtpNotificationMail($code, $user->name, $context));

        return $code;
    }

    public function verify(User $user, string $code, string $context = 'verify'): bool
    {
        $record = OtpCode::where('user_id', $user->id)
            ->where('context', $context)
            ->where('code', $code)
            ->where('expires_at', '>=', now())
            ->first();

        if (! $record) {
            return false;
        }

        $record->delete();

        return true;
    }
}
