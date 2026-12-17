<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable, HasFactory, MustVerifyEmailTrait;

    protected $fillable = [
        'name', 'first_name', 'middle_name', 'last_name', 'preferred_language',
        'email', 'password', 'role', 'store_id',
        'student_id', 'department', 'phone', 'status',
        'is_active', 'face_verified',
        'google_id', 'avatar'
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'face_verified' => 'boolean',
        'last_login_at' => 'datetime',
    ];

    protected $appends = ['full_name'];

    public function orders() { return $this->hasMany(Order::class); }
    public function transactions() { return $this->hasMany(Transaction::class); }
    public function ratings() { return $this->hasMany(Rating::class); }
    public function cartItems() { return $this->hasMany(CartItem::class); }
    public function store() { return $this->belongsTo(Store::class); }
    public function ownedStore() { return $this->hasOne(Store::class, 'vendor_id'); }
    public function faceProfile() { return $this->hasOne(FaceProfile::class); }

    public function getFullNameAttribute(): string
    {
        $parts = [
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ];

        $combined = trim(implode(' ', array_filter(
            array_map(fn ($part) => trim((string) $part), $parts),
            fn ($part) => $part !== ''
        )));

        if ($combined !== '') {
            return $combined;
        }

        return trim((string) ($this->name ?: '')) ?: 'Unnamed User';
    }

    public function isAdmin() { return $this->role === 'admin'; }

    public function isVendor() { return in_array($this->role, ['vendor', 'vendor_admin'], true); }
    public function isVendorAccount() { return $this->isVendor(); }
    public function isUser() { return $this->role === 'user'; }

    public function isCustomer(): bool
    {
        return in_array($this->role, ['user', 'student', 'faculty', 'customer'], true);
    }

    public function vendorStore(): ?Store
    {
        return $this->store ?: $this->ownedStore()->first();
    }
}