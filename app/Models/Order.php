<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_PREPARING = 'preparing';
    const STATUS_READY = 'ready';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'cashier_id', 'transaction_id', 'customer_name', 'store_id', 'order_number',
        'receipt_number', 'order_type',
        'status', 'payment_method', 'payment_status', 'total_amount',
        'delivery_address', 'contact_phone', 'notes', 'delivered_at'
    ];

    protected $casts = ['delivered_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    /** The vendor who rang up a walk-in sale (null for online orders). */
    public function cashier() { return $this->belongsTo(User::class, 'cashier_id'); }
    public function transaction() { return $this->belongsTo(Transaction::class); }
    public function store() { return $this->belongsTo(Store::class); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }
    public function payment() { return $this->hasOne(Payment::class); }
    public function ratings() { return $this->hasMany(Rating::class); }

    /**
     * Mark the order as paid.
     */
    public function markAsPaid()
    {
        if ($this->payment_status === 'paid') {
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () {
            $this->update(['payment_status' => 'paid']);
            if ($this->payment) {
                $this->payment()->update(['status' => Payment::STATUS_PAID]);
            } else {
                // Create a payment record if it doesn't exist
                $this->payment()->create([
                    'method' => $this->payment_method,
                    'amount' => $this->total_amount,
                    'status' => Payment::STATUS_PAID,
                ]);
            }

            // Update Daily Store Sales
            $dailySale = DailyStoreSale::firstOrCreate(
                ['store_id' => $this->store_id, 'date' => now()->toDateString()],
                ['revenue' => 0]
            );
            $dailySale->increment('revenue', $this->total_amount);
        });
    }

    public static function generateOrderNumber()
    {
        return 'NCA-' . strtoupper(uniqid());
    }

    /**
     * Determine if the order can be cancelled by the user.
     * Orders can only be cancelled if they are still pending.
     */
    public function canBeCancelledByClient(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Mark this order's payment as failed (cancelled / abandoned checkout).
     */
    public function markPaymentAsFailed(): void
    {
        if ($this->payment) {
            $this->payment()->update(['status' => Payment::STATUS_FAILED]);
        }

        if ($this->payment_status === 'unpaid') {
            $this->update(['payment_status' => 'failed']);
        }
    }
}
