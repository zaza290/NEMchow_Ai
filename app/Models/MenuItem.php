<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $fillable = [
        'store_id', 'name', 'description', 'price', 'image',
        'current_stock', 'low_stock_threshold', 'is_available',
        'daily_target_stock', 'status'
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'price' => 'decimal:2',
        'daily_target_stock' => 'integer',
        'current_stock' => 'integer',
        'low_stock_threshold' => 'integer',
        'status' => 'string',
    ];

    public function store() { return $this->belongsTo(Store::class); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }
    public function ratings() { return $this->hasMany(Rating::class); }
    public function wasteLogs() { return $this->hasMany(WasteLog::class); }
    public function stockAdjustments() { return $this->hasMany(StockAdjustment::class); }

    /**
     * Scope a query to only include purchasable items.
     * Purchasable = Available and In-Stock and Not Wasted/Expired.
     */
    public function scopePurchasable($query)
    {
        return $query->where('is_available', true)
                     ->where('current_stock', '>', 0)
                     ->whereIn('status', ['fresh', 'active']);
    }

    /**
     * Check if the item is in stock.
     */
    public function inStock(): bool
    {
        return $this->current_stock > 0;
    }

    /**
     * Check if the item is truly purchasable.
     */
    public function isPurchasable(): bool
    {
        return $this->is_available && $this->inStock() && in_array($this->status, ['fresh', 'active']);
    }
}
