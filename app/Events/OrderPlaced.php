<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $order;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $order)
    {
        // Eager load relationships to ensure they are included in the broadcast payload
        $this->order = $order->load(['user', 'store', 'orderItems.menuItem']);
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Admin oversight channel + the owning store's channel so the vendor
        // dashboard receives new orders in realtime.
        $channels = [
            new PrivateChannel('admin.orders'),
        ];

        if ($this->order->store_id) {
            $channels[] = new PrivateChannel('store.' . $this->order->store_id);
        }

        return $channels;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        // Use a specific name for the frontend to listen to
        return 'order.placed';
    }
}
