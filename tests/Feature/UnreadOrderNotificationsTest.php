<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnreadOrderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_count_is_limited_to_the_signed_in_users_unread_order_notifications(): void
    {
        $customer = User::factory()->create(['role' => 'student']);
        $otherCustomer = User::factory()->create(['role' => 'faculty']);

        $this->addNotification($customer, OrderStatusNotification::class, null);
        $this->addNotification($customer, OrderStatusNotification::class, now());
        $this->addNotification($customer, 'App\\Notifications\\PaymentReceiptNotification', null);
        $this->addNotification($otherCustomer, OrderStatusNotification::class, null);

        $request = Request::create('/stores', 'GET');
        $request->setUserResolver(fn () => $customer);
        $shared = app(HandleInertiaRequests::class)->share($request);

        $this->assertSame(1, $shared['unreadOrderNotifications']());
    }

    private function addNotification(User $user, string $type, $readAt): void
    {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => ['order_id' => 1],
            'read_at' => $readAt,
        ]);
    }
}
