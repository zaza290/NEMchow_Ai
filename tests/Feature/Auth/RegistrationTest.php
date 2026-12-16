<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_can_register_with_any_valid_email_domain(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'Wilmer',
            'middle_name' => 'G',
            'last_name' => 'Sanchez',
            'email' => 'wilmer@example.org',
            'phone' => '09123456789',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'wilmer@example.org')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Wilmer G Sanchez',
            'first_name' => 'Wilmer',
            'middle_name' => 'G',
            'last_name' => 'Sanchez',
            'email' => 'wilmer@example.org',
            'phone' => '+639123456789',
            'role' => 'user',
            'email_verified_at' => null,
        ]);

        $response->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_middle_name_is_optional(): void
    {
        $response = $this->post('/register', [
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'email' => 'customer@example.net',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'customer@example.net')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Test Customer',
            'middle_name' => null,
        ]);

        $response->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_registration_requires_first_and_last_name(): void
    {
        $response = $this->from('/register')->post('/register', [
            'email' => 'missingname@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['first_name', 'last_name']);

        $this->assertDatabaseMissing('users', [
            'email' => 'missingname@example.com',
        ]);
    }

    public function test_registration_rejects_invalid_philippine_phone_number(): void
    {
        $response = $this->from('/register')->post('/register', [
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'email' => 'invalidphone@example.com',
            'phone' => '12345',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', [
            'email' => 'invalidphone@example.com',
        ]);
    }
}