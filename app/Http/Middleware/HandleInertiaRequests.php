<?php

namespace App\Http\Middleware;

use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use App\Services\PaymentAvailability;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $paymentAvailability = app(PaymentAvailability::class);

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user(),
            ],
            'unreadOrderNotifications' => fn () => $request->user()?->isCustomer()
                ? $request->user()->notifications()
                    ->whereNull('read_at')
                    ->where('type', OrderStatusNotification::class)
                    ->count()
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'order_id' => fn () => $request->session()->get('order_id'),
            ],
            'adminNotifications' => fn () => $request->user()?->isAdmin()
                ? [
                    'pending_count' => Order::where('status', Order::STATUS_PENDING)->count(),
                    'pending_orders' => Order::with(['user:id,name', 'store:id,name'])
                        ->where('status', Order::STATUS_PENDING)
                        ->latest()
                        ->limit(5)
                        ->get(['id', 'order_number', 'user_id', 'store_id'])
                        ->map(fn (Order $order) => [
                            'id' => $order->id,
                            'order_number' => $order->order_number,
                            'customer_name' => $order->customer_name ?? $order->user?->name ?? 'Customer',
                            'store_name' => $order->store?->name ?? 'Store',
                        ])
                        ->values(),
                ]
                : null,
            'storageUrl' => rtrim((string) config('filesystems.disks.public.url', '/storage'), '/'),
            // Payment catalog is filtered by the same server-side availability gate used at checkout.
            'paymentTypes' => array_values($paymentAvailability->availableTypes()),
            'paymentAvailability' => [
                'online_enabled' => $paymentAvailability->onlinePaymentsEnabled(),
                'cod_enabled' => $paymentAvailability->codAvailable(),
            ],
        ]);
    }
}
