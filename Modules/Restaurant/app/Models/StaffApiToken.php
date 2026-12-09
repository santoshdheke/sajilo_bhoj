<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A mobile-app login of a staff user. The plain token is shown once, at login; only its hash is kept. */
class StaffApiToken extends Model
{
    protected $connection = 'restaurant';

    protected $fillable = ['user_id', 'name', 'token', 'last_used_at', 'expires_at'];

    protected $hidden = ['token'];

    protected $casts = [
        'last_used_at' => 'datetime',
        'expires_at'   => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Create a token for the user and return [model, plain token]. */
    public static function issue(User $user, ?string $name = null): array
    {
        $plain = Str::random(64);

        $token = static::create([
            'user_id' => $user->id,
            'name'    => $name,
            'token'   => hash('sha256', $plain),
        ]);

        return [$token, $token->id . '|' . $plain];
    }

    /** Find a valid token from its plain form ("<id>|<secret>"). */
    public static function findValid(?string $plain): ?self
    {
        if (! $plain || ! str_contains($plain, '|')) {
            return null;
        }

        [$id, $secret] = explode('|', $plain, 2);

        $token = static::with('user')->find($id);

        if (! $token || ! hash_equals($token->token, hash('sha256', $secret))) {
            return null;
        }

        if ($token->expires_at && $token->expires_at->isPast()) {
            return null;
        }

        return $token;
    }
}
