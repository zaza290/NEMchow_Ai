<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $fillable = [
        'store_id', 'menu_item_id', 'vendor_id', 'direction',
        'quantity', 'previous_quantity', 'new_quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'previous_quantity' => 'integer',
        'new_quantity' => 'integer',
    ];

    public function store() { return $this->belongsTo(Store::class); }
    public function menuItem() { return $this->belongsTo(MenuItem::class); }
    public function vendor() { return $this->belongsTo(User::class, 'vendor_id'); }
}
