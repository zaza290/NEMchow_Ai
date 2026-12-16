<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, HasFactory;

    protected $fillable = [
        'name', 'first_name', 'last_name', 'preferred_language', 'email', 'password', 'role', 'store_id',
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
        $first = trim((string) ($this->first_name ?: ''));
        $last = trim((string) ($this->last_name ?: ''));
        $combined = trim($first.' '.$last);

        if ($combined !== '') {
            return $combined;
        }

        return trim((string) ($this->name ?: '')) ?: 'Unnamed User';
    }

    public function isAdmin() { return $this->role === 'admin'; }

    /**
     * Store operators. Both the legacy `vendor_admin` role and the newer
     * `vendor` role (created by VendorSeeder) can use the vendor dashboard.
     */
    public function isVendor() { return in_array($this->role, ['vendor', 'vendor_admin'], true); }
    public function isVendorAccount() { return $this->isVendor(); }
    public function isUser() { return $this->role === 'user'; }

    /** Current and legacy customer roles that can own customer orders. */
    public function isCustomer(): bool
    {
        return in_array($this->role, ['user', 'student', 'faculty', 'customer'], true);
    }

    /**
     * The store this vendor operates, resolved from either side of the
     * user <-> store relationship.
     */
    public function vendorStore(): ?Store
    {
        return $this->store ?: $this->ownedStore()->first();
    }
}
