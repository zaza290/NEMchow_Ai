<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class CustomerNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->customer($request);
        $notifications = $user->notifications()
            ->where('type', OrderStatusNotification::class)
            ->latest()
            ->limit(30)
            ->get(['id', 'data', 'read_at', 'created_at']);
        $orderIds = $notifications->pluck('data.order_id')->filter()->unique()->values();
        $ownedOrderIds = $user->orders()->whereIn('id', $orderIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

        return response()->json([
            'unread_count' => $user->notifications()
                ->where('type', OrderStatusNotification::class)
                ->whereNull('read_at')
                ->count(),
            'notifications' => $notifications
                ->filter(fn (DatabaseNotification $notification) => in_array((int) ($notification->data['order_id'] ?? 0), $ownedOrderIds, true))
                ->map(fn (DatabaseNotification $notification) => [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Order update',
                    'message' => $notification->data['message'] ?? 'Your order status has been updated.',
                    'order_id' => (int) $notification->data['order_id'],
                    'order_number' => $notification->data['order_number'] ?? null,
                    'status' => $notification->data['status'] ?? null,
                    'read_at' => $notification->read_at?->toIso8601String(),
                    'created_at' => $notification->created_at?->toIso8601String(),
                ])->values(),
        ]);
    }

    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        $user = $this->customer($request);
        $record = $user->notifications()
            ->where('type', OrderStatusNotification::class)
            ->whereKey($notification)
            ->firstOrFail();
        $orderId = (int) ($record->data['order_id'] ?? 0);

        abort_unless($user->orders()->whereKey($orderId)->exists(), 404);

        if ($record->read_at === null) $record->markAsRead();

        return response()->json([
            'unread_count' => $user->notifications()
                ->where('type', OrderStatusNotification::class)
                ->whereNull('read_at')
                ->count(),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $user = $this->customer($request);
        $user->unreadNotifications()
            ->where('type', OrderStatusNotification::class)
            ->update(['read_at' => now()]);

        return response()->json(['unread_count' => 0]);
    }

    private function customer(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isCustomer(), 403);

        return $user;
    }
}
