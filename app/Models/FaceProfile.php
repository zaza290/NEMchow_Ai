<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaceProfile extends Model
{
    protected $fillable = [
        'user_id',
        'encrypted_descriptor',
        'is_active',
        'last_verified_at',
        'failed_attempts',
    ];

    protected $casts = [
        // The descriptor is transparently encrypted/decrypted by Laravel's
        // encrypter using APP_KEY. The database only ever holds ciphertext.
        'encrypted_descriptor' => 'encrypted:array',
        'is_active' => 'boolean',
        'last_verified_at' => 'datetime',
        'failed_attempts' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether this profile can still be used for face sign-in.
     *
     * Failed attempts are not used for permanent account lockout.
     * The face-login route is protected by request rate limiting.
     */
    public function isUsable(): bool
    {
        return $this->is_active;
    }
}