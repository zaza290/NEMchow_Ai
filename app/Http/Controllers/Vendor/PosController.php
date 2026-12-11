<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vendor\Concerns\ResolvesVendorStore;
use App\Models\DailyStoreSale;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Store;
use App\Models\User;
use App\Services\PaymongoService;
use App\Services\PaymentAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Point of Sale for a single vendor store. Unlike the old "unified" POS this
 * only ever lists and sells items that belong to the signed-in vendor's store.
 *
 * Cash sales settle at the counter. GCash and Maya sales are settled only
 * after PayMongo confirms the hosted checkout session.
 */
class PosController extends Controller
{
    use ResolvesVendorStore;

    public function __construct(
        private PaymongoService $paymongoService,
        private PaymentAvailability $paymentAvailability,
    )
    {
    }

    public function index(Request $request)
    {
        $store = $this->vendorStore($request);

        $menuItems = MenuItem::where('store_id', $store->id)
            ->where('is_available', true)
            ->orderBy('name')
            ->get(['id', 'name', 'price', 'current_stock', 'image', 'is_available']);

        $recentWalkIn = Order::with(['orderItems.menuItem:id,name'])
            ->where('store_id', $store->id)
            ->where('order_type', 'walk_in')
            ->latest()
            ->take(10)
            ->get();

        $stats = [
            'total_sales_today' => (float) Order::where('store_id', $store->id)
                ->whereDate('created_at', today())
                ->where('payment_status', 'paid')
                ->sum('total_amount'),
            'orders_today' => Order::where('store_id', $store->id)
                ->whereDate('created_at', today())
                ->count(),
        ];

        return Inertia::render('Vendor/Pos/Index', [
            'store' => $store->only(['id', 'name', 'is_open']),
            'menuItems' => $menuItems,
            'recent_walk_in' => $recentWalkIn,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request)
    {
        $store = $this->vendorStore($request);
        $requestedMethod = $request->input('payment_method');
        $catalog = config('payments.types', []);
        if (isset($catalog[$requestedMethod]['requires_account_number'])
            && $catalog[$requestedMethod]['requires_account_number']
            && !$this->paymentAvailability->isAvailable($requestedMethod)) {
            return back()->withErrors([
                'payment_method' => 'Online payments are temporarily unavailable. Choose Cash on Delivery if it is shown here.',
            ])->with('error', 'Online payments are temporarily unavailable. Choose Cash on Delivery if it is shown here.');
        }

        $data = $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.menu_item_id' => 'required|integer|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'payment_method' => 'required|in:'.implode(',', array_keys($this->paymentAvailability->availableTypes())),
            // Only meaningful for counter cash; omitted/empty for GCash/Maya.
            'amount_tendered' => 'nullable|numeric|min:0',
        ]);

        $cashierId = $request->user()->id;
        $isWalletPayment = in_array($data['payment_method'], ['gcash', 'paymaya'], true);

        try {
            $order = DB::transaction(function () use ($data, $store, $cashierId, $isWalletPayment) {
                // Serialise receipt-number allocation for this store. `FOR
                // UPDATE` cannot be combined with an aggregate query, so lock
                // the store row itself before reading the current maximum.
                Store::whereKey($store->id)->lockForUpdate()->first();

                $total = 0;
                $rows = [];

                foreach ($data['items'] as $item) {
                    $menuItem = MenuItem::lockForUpdate()->findOrFail($item['menu_item_id']);

                    // Ownership guard - never let a vendor sell another store's item.
                    if ((int) $menuItem->store_id !== (int) $store->id) {
                        throw new \RuntimeException('You can only sell items that belong to your own store.');
                    }

                    if ($menuItem->current_stock < $item['quantity']) {
                        throw new \RuntimeException("Insufficient stock for '{$menuItem->name}'. Only {$menuItem->current_stock} left.");
                    }

                    $subtotal = $menuItem->price * $item['quantity'];
                    $total += $subtotal;
                    $rows[] = [
                        'menu_item_id' => $menuItem->id,
                        'quantity' => $item['quantity'],
                        'price' => $menuItem->price,
                        'subtotal' => $subtotal,
                    ];

                    $menuItem->decrement('current_stock', $item['quantity']);
                }

                // Cash handed over + change given, only for counter cash sales.
                $amountTendered = null;
                $changeDue = null;

                if ($data['payment_method'] === 'cod' && isset($data['amount_tendered'])) {
                    $amountTendered = round((float) $data['amount_tendered'], 2);

                    if ($amountTendered < $total) {
                        throw new \RuntimeException('Amount tendered is less than the total due.');
                    }

                    $changeDue = round($amountTendered - $total, 2);
                }

                // Sequential receipt number, unique per store (see the
                // orders_store_id_receipt_number_unique index).
                $receiptNumber = ((int) Order::where('store_id', $store->id)->max('receipt_number')) + 1;

                // Wallet payments stay unpaid until PayMongo confirms them.
                $order = Order::create([
                    'user_id' => $this->getOrCreateWalkInUser()->id,
                    'cashier_id' => $cashierId,
                    'customer_name' => ($data['customer_name'] ?? null) ?: 'Walk-in Customer',
                    'store_id' => $store->id,
                    'order_number' => Order::generateOrderNumber(),
                    'receipt_number' => $receiptNumber,
                    'order_type' => 'walk_in',
                    'status' => $isWalletPayment ? 'pending' : 'confirmed',
                    'payment_method' => $data['payment_method'],
                    'payment_status' => $isWalletPayment ? 'unpaid' : 'paid',
                    'total_amount' => $total,
                    'delivery_address' => 'Walk-in',
                    'contact_phone' => 'N/A',
                    'notes' => 'Vendor POS sale - '.$store->name,
                ]);

                $order->orderItems()->createMany($rows);

                Payment::create([
                    'order_id' => $order->id,
                    'method' => $data['payment_method'],
                    'amount' => $total,
                    'amount_tendered' => $amountTendered,
                    'change_due' => $changeDue,
                    'status' => $isWalletPayment ? Payment::STATUS_PENDING : Payment::STATUS_PAID,
                ]);

                if (! $isWalletPayment) {
                    $this->updateDailySales($store->id, $total);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            // Log the full technical detail (including any SQL error) but only
            // ever show the cashier a friendly, non-technical message.
            Log::error('Vendor POS sale failed', [
                'store_id' => $store->id,
                'payment_method' => $data['payment_method'] ?? null,
                'items' => $data['items'] ?? [],
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            // Business-rule errors (stock, ownership, tendered) keep their safe
            // wording; anything unexpected gets the generic message.
            $friendly = $e instanceof \RuntimeException
                ? $e->getMessage()
                : 'Sale could not be completed. Please try again.';

            return back()->withErrors(['pos' => $friendly])->with('error', $friendly);
        }

        if ($isWalletPayment) {
            $order->load('orderItems.menuItem');
            $lineItems = $order->orderItems->map(fn ($item) => [
                'amount' => (int) round((float) $item->price * 100),
                'currency' => 'PHP',
                'description' => $item->menuItem?->name ?? 'Menu item',
                'name' => $item->menuItem?->name ?? 'Menu item',
                'quantity' => (int) $item->quantity,
            ])->all();

            try {
                $checkoutSession = $this->paymongoService->createCheckoutSession(
                    $lineItems,
                    route('vendor.pos.payment-success', $order),
                    route('vendor.pos.payment-cancel', $order),
                    'NEMChow AI POS order '.$order->order_number,
                    [$data['payment_method']],
                    false
                );
            } catch (\Throwable $e) {
                Log::error('PayMongo POS checkout could not be created', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
                $checkoutSession = null;
            }

            $checkoutSessionId = $checkoutSession['id'] ?? null;
            $checkoutUrl = $checkoutSession['attributes']['checkout_url'] ?? null;

            if (! is_string($checkoutSessionId) || ! is_string($checkoutUrl) || $checkoutUrl === '') {
                $this->failPendingWalletSale($order);
                $message = 'Could not start the wallet checkout. No receipt was issued; try again or choose cash.';

                return back()->withErrors(['pos' => $message])->with('error', $message);
            }

            $order->payment()->update(['checkout_session_id' => $checkoutSessionId]);

            return Inertia::location($checkoutUrl);
        }

        return redirect()->route('vendor.pos.receipt', $order->id)
            ->with('success', 'Walk-in sale '.$order->order_number.' completed.');
    }

    /**
     * Verify the provider's checkout status before recording a wallet sale as paid.
     */
    public function paymentSuccess(Request $request, Order $order)
    {
        $store = $this->vendorStore($request);
        abort_unless(
            (int) $order->store_id === (int) $store->id && $order->order_type === 'walk_in',
            404
        );

        if ($order->payment_status === 'paid') {
            return redirect()->route('vendor.pos.receipt', $order);
        }

        $payment = $order->payment;
        abort_unless($payment && in_array($payment->method, ['gcash', 'paymaya'], true), 404);

        if ($order->payment_status !== 'unpaid' || $payment->status !== Payment::STATUS_PENDING) {
            return redirect()->route('vendor.pos.index')
                ->with('error', 'This payment is no longer pending. No receipt was issued.');
        }

        $sessionId = $payment->checkout_session_id;
        $checkoutSession = $sessionId
            ? $this->paymongoService->retrieveCheckoutSession($sessionId)
            : null;

        $expectedAmount = (int) round((float) $order->total_amount * 100);
        if (
            ! $checkoutSession
            || ($checkoutSession['id'] ?? null) !== $sessionId
            || ! $this->paymongoService->checkoutSessionIsPaid($checkoutSession, $expectedAmount)
        ) {
            Log::warning('PayMongo returned to POS without a verified payment', [
                'order_id' => $order->id,
                'checkout_session_id' => $sessionId,
            ]);

            return redirect()->route('vendor.pos.index')
                ->with('error', 'Payment has not been confirmed. Do not issue a receipt yet.');
        }

        $referenceNumber = $this->paymongoService->checkoutPaymentReference($checkoutSession);
        $settlement = DB::transaction(function () use ($order, $referenceNumber) {
            $lockedOrder = Order::with('payment')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->payment_status === 'paid') {
                return 'already-paid';
            }

            if ($lockedOrder->payment_status !== 'unpaid' || $lockedOrder->status !== 'pending') {
                return 'not-pending';
            }

            $lockedOrder->payment->update([
                'status' => Payment::STATUS_PAID,
                'reference_number' => $referenceNumber,
            ]);
            $lockedOrder->update([
                'status' => 'confirmed',
                'payment_status' => 'paid',
            ]);

            return 'settled';
        });

        if ($settlement === 'not-pending') {
            return redirect()->route('vendor.pos.index')
                ->with('error', 'This payment is no longer pending. No receipt was issued.');
        }

        if ($settlement === 'settled') {
            $this->updateDailySales($store->id, $order->total_amount);
            $order->refresh();
            broadcast(new \App\Events\OrderStatusUpdated($order));
        }

        return redirect()->route('vendor.pos.receipt', $order);
    }

    /**
     * Release reserved stock when the customer cancels hosted wallet checkout.
     */
    public function paymentCancel(Request $request, Order $order)
    {
        $store = $this->vendorStore($request);
        abort_unless(
            (int) $order->store_id === (int) $store->id && $order->order_type === 'walk_in',
            404
        );

        if ($order->payment_status === 'paid') {
            return redirect()->route('vendor.pos.receipt', $order);
        }

        $this->failPendingWalletSale($order);

        return redirect()->route('vendor.pos.index')
            ->with('error', 'Wallet payment was cancelled. No receipt was issued.');
    }

    /**
     * Printable receipt for a walk-in sale. Strictly scoped to the signed-in
     * vendor's own store so a receipt can never be opened across stores.
     */
    public function receipt(Request $request, Order $order)
    {
        $store = $this->vendorStore($request);

        abort_unless((int) $order->store_id === (int) $store->id, 403);
        abort_unless($order->payment_status === 'paid', 404);

        $order->load(['store', 'orderItems.menuItem', 'payment', 'cashier']);

        return Inertia::render('Orders/Receipt', [
            'order' => $order,
            'actions' => true,
            'autoPrint' => false,
        ]);
    }

    private function updateDailySales(?int $storeId, $amount): void
    {
        $sale = DailyStoreSale::firstOrCreate(
            ['store_id' => $storeId ?? 0, 'date' => now()->toDateString()],
            ['revenue' => 0]
        );

        $sale->increment('revenue', $amount);
    }

    private function failPendingWalletSale(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $lockedOrder = Order::with('orderItems')
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->payment_status !== 'unpaid' || $lockedOrder->status !== 'pending') {
                return;
            }

            foreach ($lockedOrder->orderItems as $item) {
                $menuItem = MenuItem::lockForUpdate()->find($item->menu_item_id);
                if ($menuItem) {
                    $menuItem->increment('current_stock', $item->quantity);
                }
            }

            $lockedOrder->payment()->update(['status' => Payment::STATUS_FAILED]);
            $lockedOrder->update([
                'status' => 'cancelled',
                'payment_status' => 'failed',
            ]);
        });
    }

    private function getOrCreateWalkInUser(): User
    {
        return User::firstOrCreate(
            ['email' => 'walkin@nemsu.edu.ph'],
            [
                'name' => 'Walk-in Customer',
                'password' => bcrypt(Str::random(32)),
                'role' => 'user',
            ]
        );
    }
}
