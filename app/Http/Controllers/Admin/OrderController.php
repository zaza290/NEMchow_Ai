<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Events\OrderStatusUpdated;
use App\Notifications\OrderStatusNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['user', 'store', 'orderItems.menuItem', 'payment'])
            ->latest()->paginate(20);

        return Inertia::render('Admin/Orders/Index', ['orders' => $orders]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,preparing,ready,delivered,cancelled'
        ]);

        $statusChanged = $order->status !== $request->status;
        if ($statusChanged) {
            $order->update([
                'status' => $request->status,
                ...($request->status === Order::STATUS_DELIVERED ? ['delivered_at' => now()] : []),
            ]);

            broadcast(new OrderStatusUpdated($order));
            if ($order->order_type !== 'walk_in') {
                $order->user?->notify(new OrderStatusNotification($order));
            }
        }

        return back()->with('success', 'Order status updated!');
    }

    public function verifyPayment(Request $request, Order $order)
    {
        try {
            $order->markAsPaid();

            // Send real-time notification
            broadcast(new OrderStatusUpdated($order));

            return back()->with('success', 'Payment verified and inventory updated!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
