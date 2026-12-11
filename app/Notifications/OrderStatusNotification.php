<?php
namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $orderNumber = $this->order->order_number ?: '#'.$this->order->id;
        [$title, $message] = match ($this->order->status) {
            Order::STATUS_CONFIRMED => ['Order accepted', "Order {$orderNumber} has been accepted and confirmed."],
            Order::STATUS_PREPARING => ['Order being prepared', "Order {$orderNumber} is now being prepared."],
            Order::STATUS_READY => ['Order ready', "Order {$orderNumber} is ready for pickup or delivery."],
            Order::STATUS_DELIVERED => ['Order completed', "Order {$orderNumber} has been delivered."],
            Order::STATUS_CANCELLED => ['Order cancelled', "Order {$orderNumber} has been cancelled."],
            default => ['Order status updated', "Order {$orderNumber} is now {$this->order->status}."],
        };

        return [
            'title' => $title,
            'order_id' => $this->order->id,
            'order_number' => $orderNumber,
            'status' => $this->order->status,
            'message' => $message,
        ];
    }
}
