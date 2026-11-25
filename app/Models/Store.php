<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    protected $fillable = ['vendor_id', 'name', 'slug', 'description', 'image', 'is_open', 'opening_hours'];

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function vendor() { return $this->belongsTo(User::class, 'vendor_id'); }
    public function users() { return $this->hasMany(User::class); }
    public function menuItems() { return $this->hasMany(MenuItem::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function ratings() { return $this->hasMany(Rating::class); }
    public function dailySales() { return $this->hasMany(DailyStoreSale::class); }
    public function wasteLogs() { return $this->hasMany(WasteLog::class); }

    public function getAverageRatingAttribute()
    {
        return $this->ratings()->avg('rating') ?? 0;
    }
}
