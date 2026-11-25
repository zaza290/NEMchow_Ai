<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesImageUploads;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\CartItem;
use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Jobs\AutoProgressOrder;
use App\Notifications\PaymentReceiptNotification;
use App\Services\PaymongoService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class OrderController extends Controller
{
    use ValidatesImageUploads;

    protected $paymongoService;

    public function __construct(PaymongoService $paymongoService)
    {
        $this->paymongoService = $paymongoService;
    }
    public function index()
    {
        $orders = Order::with(['store', 'orderItems.menuItem', 'payment'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return Inertia::render('Orders/Index', ['orders' => $orders]);
    }

    public function store(Request $request)
    {
        $paymentTypes = array_keys(config('payments.types', []));
        $onlineTypes = array_keys(array_filter(config('payments.types', []), fn ($type) => $type['requires_account_number']));

        $request->validate(array_merge([
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'payment_method' => 'required|in:' . implode(',', $paymentTypes),
            'delivery_address' => 'required|string',
            'contact_phone' => 'required|string',
            'notes' => 'nullable|string',
            'account_number' => 'required_if:payment_method,' . implode(',', $onlineTypes) . '|nullable|string',
            'reference_number' => 'nullable|string',
        ], $this->imageRules($request, 'proof_image', ['jpg', 'jpeg', 'png', 'webp'], 2048)));

        try {
            $checkoutUrl = DB::transaction(function () use ($request) {
                $totalAmount = 0;
                $itemsByStore = [];

                // 1. Group items by store and validate stock
                foreach ($request->items as $item) {
                    $menuItem = MenuItem::lockForUpdate()->findOrFail($item['menu_item_id']);

                    if (!$menuItem->isPurchasable()) {
                        throw new \Exception("The item '{$menuItem->name}' is no longer available.");
                    }

                    if ($menuItem->current_stock < $item['quantity']) {
                        throw new \Exception("Insufficient stock for '{$menuItem->name}'. Only {$menuItem->current_stock} left.");
                    }

                    $subtotal = $menuItem->price * $item['quantity'];
                    $totalAmount += $subtotal;

                    $itemsByStore[$menuItem->store_id][] = [
                        'menu_item_id' => $menuItem->id,
                        'quantity' => $item['quantity'],
                        'price' => $menuItem->price,
                        'subtotal' => $subtotal,
                    ];

                    $menuItem->decrement('current_stock', $item['quantity']);
                }

                // 2. Create Transaction
                $transaction = Transaction::create([
                    'user_id' => Auth::id(),
                    'total_amount' => $totalAmount,
                    'payment_method' => $request->payment_method,
                    'payment_status' => 'pending',
                ]);

                // 3. Create Orders for each store
                foreach ($itemsByStore as $storeId => $items) {
                    $orderTotal = collect($items)->sum('subtotal');

                    $order = Order::create([
                        'user_id' => Auth::id(),
                        'transaction_id' => $transaction->id,
                        'store_id' => $storeId,
                        'order_number' => Order::generateOrderNumber(),
                        'status' => 'pending',
                        'payment_method' => $request->payment_method,
                        'payment_status' => 'unpaid',
                        'total_amount' => $orderTotal,
                        'contact_phone' => $request->contact_phone,
                        'delivery_address' => $request->delivery_address,
                        'notes' => $request->notes,
                    ]);

                    $order->orderItems()->createMany($items);

                    // Create Payment record for this specific order
                    $paymentData = [
                        'order_id' => $order->id,
                        'method' => $request->payment_method,
                        'amount' => $orderTotal,
                        'status' => Payment::STATUS_PENDING,
                        'account_number' => $request->account_number,
                    ];

                    if ($request->has('reference_number')) {
                        $paymentData['reference_number'] = $request->reference_number;
                    }

                    if ($request->hasFile('proof_image')) {
                        $path = $request->file('proof_image')->store('payments', 'public');
                        $paymentData['proof_image'] = $path;
                    }

                    Payment::create($paymentData);

                    // Broadcast events for each vendor
                    broadcast(new OrderPlaced($order));
                    broadcast(new OrderStatusUpdated($order));
                }

                // 4. Clear the user's cart after successful order creation
                CartItem::where('user_id', Auth::id())->delete();

                // 5. Handle PayMongo Checkout for the entire transaction
                if (in_array($request->payment_method, ['gcash', 'paymaya'])) {
                    $amountInCentavos = (int) round($totalAmount * 100);

                    $lineItems = [
                        [
                            'amount' => $amountInCentavos,
                            'currency' => 'PHP',
                            'description' => "Payment for Multi-store Order",
                            'name' => "NEMChow AI Multi-Vendor Payment",
                            'quantity' => 1,
                        ]
                    ];

                    $checkoutSession = $this->paymongoService->createCheckoutSession(
                        $lineItems,
                        route('transaction.success', ['transaction' => $transaction->id]),
                        route('transaction.cancel', ['transaction' => $transaction->id]),
                        "NEMChow AI Transaction #{$transaction->id}",
                        [$request->payment_method]
                    );

                    $checkoutSessionId = $checkoutSession['id'] ?? null;
                    $checkoutUrl = $checkoutSession['attributes']['checkout_url'] ?? null;
                    if (is_string($checkoutSessionId) && is_string($checkoutUrl) && $checkoutUrl !== '') {
                        foreach ($transaction->orders as $order) {
                            $order->payment()->update(['checkout_session_id' => $checkoutSessionId]);
                        }

                        return $checkoutUrl;
                    }

                    throw new \Exception("Failed to initialize payment. Please try again.");
                }

                return null;
            });

            if ($checkoutUrl) {
                return Inertia::location($checkoutUrl);
            }

            return redirect()->route('orders.index')->with('success', 'Orders placed successfully!');

        } catch (\Exception $e) {
            Log::error('Order Creation Failed', ['message' => $e->getMessage()]);

            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 500);
            }

            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function confirmDelivery(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        try {
            DB::transaction(function () use ($order) {
                $order->update([
                    'status' => 'delivered',
                    'delivered_at' => now(),
                ]);

                // For COD, marking as delivered means it's paid and stock should be deducted
                if ($order->payment_method === 'cod') {
                    $order->markAsPaid();
                }

                // Send real-time notification to Admin
                broadcast(new OrderStatusUpdated($order));
            });

            return back()->with('success', 'Order confirmed as delivered!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Cancel the order if it's still pending.
     */
    public function cancel(Order $order)
    {        if ($order->user_id !== Auth::id()) {
            return back()->with('error', 'Unauthorized action.');
        }

        if (!$order->canBeCancelledByClient()) {
            return back()->with('error', 'Order cannot be cancelled as it is already being processed.');
        }

        try {
            DB::transaction(function () use ($order) {
                // Restore stock for each item
                foreach ($order->orderItems as $item) {
                    $item->menuItem()->increment('current_stock', $item->quantity);
                }

                $order->update(['status' => Order::STATUS_CANCELLED]);
            });

            return back()->with('success', 'Order has been cancelled successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to cancel order: ' . $e->getMessage());
        }
    }

    public function show(Order $order)
    {
        if ($order->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403);
        }

        $order->load(['store', 'orderItems.menuItem', 'payment', 'ratings']);

        return Inertia::render('Orders/Show', ['order' => $order]);
    }
}
