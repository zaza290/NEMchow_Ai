<?php

namespace App\Http\Controllers\Vendor;

use App\Events\OrderStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Incoming orders for a single store with status updates
 * (confirmed -> preparing -> ready -> delivered).
 */
class OrderController extends Controller
{
    use ResolvesVendorStore;

    private const UPDATABLE = ['pending', 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled'];

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);

        $status = $request->string('status')->toString();

        $query = Order::with(['orderItems.menuItem:id,name', 'user:id,name', 'payment'])
            ->where('store_id', $store->id);

        if ($status !== '' && in_array($status, self::UPDATABLE, true)) {
            $query->where('status', $status);
        }

        $orders = $query->latest()->paginate(20)->withQueryString();

        return Inertia::render('Vendor/Orders/Index', [
            'store' => $store->only(['id', 'name']),
            'orders' => $orders,
            'filters' => ['status' => $status],
            'counts' => [
                'pending' => Order::where('store_id', $store->id)->whereIn('status', ['pending', 'confirmed'])->count(),
                'preparing' => Order::where('store_id', $store->id)->where('status', 'preparing')->count(),
                'ready' => Order::where('store_id', $store->id)->where('status', 'ready')->count(),
                'completed' => Order::where('store_id', $store->id)->where('status', 'delivered')->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $store = $this->vendorStore($request);

        abort_unless((int) $order->store_id === (int) $store->id, 403);

        $data = $request->validate([
            'status' => 'required|in:'.implode(',', self::UPDATABLE),
        ]);

        if (
            in_array($order->payment_method, ['gcash', 'paymaya'], true)
            && $order->payment_status !== 'paid'
        ) {
            return back()->with('error', 'Wallet payment must be confirmed before this order can be updated.');
        }

        $statusChanged = $order->status !== $data['status'];
        if ($statusChanged) {
            $order->update([
                'status' => $data['status'],
                ...($data['status'] === Order::STATUS_DELIVERED ? ['delivered_at' => now()] : []),
            ]);

            // Realtime and database notifications are sent only after the status is persisted.
            broadcast(new OrderStatusUpdated($order));
            if ($order->order_type !== 'walk_in') {
                $order->user?->notify(new OrderStatusNotification($order));
            }
        }

        return back()->with('success', "Order {$order->order_number} marked as {$data['status']}.");
    }
}
