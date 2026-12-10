<?php

namespace Modules\Restaurant\Support;

use Modules\Restaurant\Mail\VerificationCodeMail;
use Modules\Restaurant\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * 6-digit email codes: verifying an owner's email (PURPOSE_VERIFY) and resetting a forgotten password
 * (PURPOSE_RESET). Each purpose has its own code, so one never unlocks the other.
 * Only a hash of the code is kept (in the cache), it expires after 15 minutes,
 * allows 5 wrong tries, and a new one can be sent once a minute.
 */
class EmailCode
{
    public const TTL_MINUTES  = 15;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_AFTER = 60; // seconds

    public const PURPOSE_VERIFY = 'verify';
    public const PURPOSE_RESET  = 'reset';

    public static function send(User $user, string $purpose = self::PURPOSE_VERIFY): void
    {
        $code = (string) random_int(100000, 999999);

        Cache::put(self::key($user, 'code', $purpose), ['hash' => Hash::make($code), 'email' => $user->email, 'attempts' => 0],
            now()->addMinutes(self::TTL_MINUTES));
        Cache::put(self::key($user, 'sent', $purpose), now()->timestamp, self::RESEND_AFTER);

        Mail::to($user->email)->send(new VerificationCodeMail($user, $code, $purpose));
    }

    public static function hasActiveCode(User $user, string $purpose = self::PURPOSE_VERIFY): bool
    {
        return ($entry = Cache::get(self::key($user, 'code', $purpose))) && $entry['email'] === $user->email;
    }

    /** Seconds until another code may be sent (0 = now). */
    public static function resendIn(User $user, string $purpose = self::PURPOSE_VERIFY): int
    {
        $sent = Cache::get(self::key($user, 'sent', $purpose));

        return $sent ? max(0, self::RESEND_AFTER - (now()->timestamp - $sent)) : 0;
    }

    /** Returns null when the code is right, otherwise a message for the user. */
    public static function check(User $user, string $code, string $purpose = self::PURPOSE_VERIFY): ?string
    {
        $entry = Cache::get(self::key($user, 'code', $purpose));

        if (! $entry || $entry['email'] !== $user->email) {
            return 'This code has expired. Please send a new one.';
        }
        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            return 'Too many wrong tries. Please send a new code.';
        }
        if (! Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            Cache::put(self::key($user, 'code', $purpose), $entry, now()->addMinutes(self::TTL_MINUTES));
            $left = self::MAX_ATTEMPTS - $entry['attempts'];

            return $left > 0 ? "That code isn't right. {$left} " . ($left === 1 ? 'try' : 'tries') . ' left.'
                             : 'Too many wrong tries. Please send a new code.';
        }

        Cache::forget(self::key($user, 'code', $purpose));

        return null;
    }

    private static function key(User $user, string $suffix, string $purpose): string
    {
        $prefix = $purpose === self::PURPOSE_RESET ? 'password-reset' : 'email-verify';

        return "{$prefix}:{$suffix}:{$user->id}";
    }
}
