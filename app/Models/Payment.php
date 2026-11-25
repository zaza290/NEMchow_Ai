<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';
    const STATUS_FAILED = 'failed';

    protected $fillable = [
        'order_id', 'method', 'amount', 'amount_tendered', 'change_due',
        'account_number', 'reference_number', 'checkout_session_id', 'proof_image', 'status',
    ];

    public function order() { return $this->belongsTo(Order::class); }
}
