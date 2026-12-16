<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'total_amount',
        'payment_method',
        'payment_status',
        'reference_number',
        'checkout_token',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Mark the transaction and all associated orders as paid.
     */
    public function markAsPaid()
    {
        $this->update(['payment_status' => 'paid']);

        foreach ($this->orders as $order) {
            $order->markAsPaid();
        }
    }
}
