<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_vendor_accounts_are_redirected_to_the_vendor_dashboard(): void
    {
        $staleErrors = (new ViewErrorBag())->put(
            'default',
            new MessageBag(['email' => ['Stale validation error']])
        );
        $store = Store::create([
            'name' => 'Vendor Store',
            'slug' => 'vendor-store',
            'is_open' => true,
        ]);
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'store_id' => $store->id,
            'is_active' => true,
        ]);

        $response = $this->withSession([
            'errors' => $staleErrors,
            'success' => 'stale success message',
            'error' => 'stale error message',
        ])->post('/login', [
            'email' => $vendor->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($vendor);
        $response->assertRedirect(route('vendor.dashboard'));
        $this->assertFalse(session()->has('errors'));
        $this->assertFalse(session()->has('success'));
        $this->assertFalse(session()->has('error'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
