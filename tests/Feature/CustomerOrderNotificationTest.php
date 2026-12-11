<?php

namespace Tests\Feature;

use App\Events\OrderStatusUpdated;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CustomerOrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_status_changes_notify_only_the_order_owner_and_same_status_does_not_duplicate(): void
    {
        Event::fake([OrderStatusUpdated::class]);
        [$customer, $store, $order] = $this->customerOrder();
        $otherCustomer = User::factory()->create(['role' => 'user']);
        $vendor = User::factory()->create(['role' => 'vendor', 'store_id' => $store->id, 'is_active' => true]);

        $this->actingAs($vendor)->patch(route('vendor.orders.status', $order), ['status' => Order::STATUS_CONFIRMED])->assertRedirect();
        $this->assertSame(1, $customer->notifications()->where('type', OrderStatusNotification::class)->count());
        $this->assertSame(0, $otherCustomer->notifications()->count());

        $notification = $customer->notifications()->first();
        $this->assertSame('Order accepted', $notification->data['title']);
        $this->assertSame('NCA-TEST-1', $notification->data['order_number']);
        $this->assertSame(Order::STATUS_CONFIRMED, $notification->data['status']);

        $this->actingAs($vendor)->patch(route('vendor.orders.status', $order), ['status' => Order::STATUS_CONFIRMED])->assertRedirect();
        $this->assertSame(1, $customer->notifications()->where('type', OrderStatusNotification::class)->count());
    }

    public function test_admin_status_changes_notify_the_customer_and_foreign_vendor_cannot_trigger_updates(): void
    {
        Event::fake([OrderStatusUpdated::class]);
        [$customer, $store, $order] = $this->customerOrder();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_PREPARING])->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_PREPARING])->assertRedirect();
        $this->assertSame(1, $customer->notifications()->where('type', OrderStatusNotification::class)->count());
        $this->assertSame('Order being prepared', $customer->notifications()->first()->data['title']);

        $otherStore = Store::create(['name' => 'Other Store', 'slug' => 'other-store', 'is_open' => true]);
        $otherVendor = User::factory()->create(['role' => 'vendor', 'store_id' => $otherStore->id, 'is_active' => true]);
        $this->actingAs($otherVendor)
            ->patch(route('vendor.orders.status', $order), ['status' => Order::STATUS_READY])
            ->assertForbidden();
        $this->assertSame(1, $customer->notifications()->where('type', OrderStatusNotification::class)->count());
        $this->assertSame(Order::STATUS_PREPARING, $order->fresh()->status);
    }

    public function test_customer_can_list_open_and_mark_only_their_order_notifications_read(): void
    {
        [$customer, , $order] = $this->customerOrder('NCA-TEST-1', 'student');
        [$otherCustomer, , $otherOrder] = $this->customerOrder('NCA-TEST-2');
        $customer->notify(new OrderStatusNotification($order));
        $otherCustomer->notify(new OrderStatusNotification($otherOrder));
        $notification = $customer->notifications()->first();

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('auth.user.role', 'student')
                ->where('unreadOrderNotifications', 1));

        $this->actingAs($customer)
            ->getJson(route('customer.notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.order_number', 'NCA-TEST-1')
            ->assertJsonPath('notifications.0.title', 'Order status updated');

        $this->actingAs($customer)
            ->patchJson(route('customer.notifications.read', $notification->id))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherCustomer->notifications()->first()->read_at);
    }

    public function test_customer_can_mark_all_order_notifications_read_and_cannot_read_another_customers_record(): void
    {
        [$customer, , $order] = $this->customerOrder();
        [$otherCustomer, , $otherOrder] = $this->customerOrder('NCA-TEST-2');
        $customer->notify(new OrderStatusNotification($order));
        $otherCustomer->notify(new OrderStatusNotification($otherOrder));
        $foreignNotification = $otherCustomer->notifications()->first();

        $this->actingAs($customer)
            ->patchJson(route('customer.notifications.read', $foreignNotification->id))
            ->assertNotFound();
        $this->assertNull($foreignNotification->fresh()->read_at);

        $this->patchJson(route('customer.notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
        $this->assertNotNull($customer->notifications()->first()->read_at);
        $this->assertNull($otherCustomer->notifications()->first()->read_at);
    }

    public function test_non_customer_roles_cannot_use_customer_notification_endpoints(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson(route('customer.notifications.index'))
            ->assertForbidden();
    }

    private function customerOrder(string $orderNumber = 'NCA-TEST-1', string $role = 'user'): array
    {
        $customer = User::factory()->create(['role' => $role]);
        $store = Store::create(['name' => 'Test Store', 'slug' => 'test-store-'.$customer->id, 'is_open' => true]);
        $order = Order::create([
            'user_id' => $customer->id,
            'store_id' => $store->id,
            'order_number' => $orderNumber,
            'status' => Order::STATUS_PENDING,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'total_amount' => 80,
            'delivery_address' => 'Main campus',
            'contact_phone' => '09170000000',
            'order_type' => 'delivery',
        ]);

        return [$customer, $store, $order];
    }
}
