<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStoreAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_store_with_vendor_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.stores.store'), [
            'name' => 'Test Kitchen',
            'description' => 'Fresh meals',
            'is_open' => true,
            'vendor_name' => 'Test Vendor',
            'vendor_email' => 'test.vendor@example.com',
            'vendor_password' => 'Vendor@12345',
            'vendor_password_confirmation' => 'Vendor@12345',
        ]);

        $response->assertRedirect(route('admin.stores.index'));

        $store = Store::where('slug', 'test-kitchen')->firstOrFail();
        $vendor = User::where('email', 'test.vendor@example.com')->firstOrFail();

        $this->assertSame('vendor', $vendor->role);
        $this->assertTrue((bool) $vendor->is_active);
        $this->assertSame($store->id, $vendor->store_id);
        $this->assertSame($vendor->id, $store->vendor_id);
        $this->assertTrue(Hash::check('Vendor@12345', $vendor->password));
    }

    public function test_store_and_vendor_are_not_created_when_vendor_email_is_duplicate(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'is_active' => true,
        ]);
        User::factory()->create([
            'email' => 'existing@example.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($admin)->from(route('admin.stores.index'))
            ->post(route('admin.stores.store'), [
                'name' => 'Duplicate Account Store',
                'is_open' => true,
                'vendor_name' => 'Existing Vendor',
                'vendor_email' => 'existing@example.com',
                'vendor_password' => 'Vendor@12345',
                'vendor_password_confirmation' => 'Vendor@12345',
            ]);

        $response->assertSessionHasErrors('vendor_email');
        $this->assertFalse(Store::where('name', 'Duplicate Account Store')->exists());
    }
}
