<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\FaceProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

        $response->assertRedirect(route('dashboard', absolute: false));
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

        $response->assertRedirect(route('dashboard', absolute: false));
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

    public function test_registration_rejects_a_face_already_registered_to_another_account(): void
    {
        $existingUser = User::factory()->create([
            'face_verified' => true,
        ]);

        $descriptor = array_fill(0, 128, 0.0);

        FaceProfile::create([
            'user_id' => $existingUser->id,
            'encrypted_descriptor' => $descriptor,
            'is_active' => true,
        ]);

        $response = $this->from('/register')->post('/register', [
            'first_name' => 'Another',
            'last_name' => 'Customer',
            'email' => 'duplicate-face@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'face_descriptor' => $descriptor,
            'face_consent' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('face_descriptor');

        $this->assertDatabaseMissing('users', [
            'email' => 'duplicate-face@example.com',
        ]);

        $this->assertDatabaseHas('face_profiles', [
            'user_id' => $existingUser->id,
        ]);

        $this->assertGuest();
    }

    public function test_registration_succeeds_with_a_different_face_descriptor(): void
    {
        $existingUser = User::factory()->create([
            'face_verified' => true,
        ]);

        FaceProfile::create([
            'user_id' => $existingUser->id,
            'encrypted_descriptor' => array_fill(0, 128, 0.0),
            'is_active' => true,
        ]);

        $newDescriptor = array_fill(0, 128, 1.0);

        $response = $this->post('/register', [
            'first_name' => 'New',
            'last_name' => 'Customer',
            'email' => 'different-face@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'face_descriptor' => $newDescriptor,
            'face_consent' => '1',
        ]);

        $user = User::where('email', 'different-face@example.com')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->face_verified);

        $this->assertDatabaseHas('face_profiles', [
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_succeeds_when_an_existing_face_profile_is_unreadable(): void
    {
        $existingUser = User::factory()->create([
            'face_verified' => false,
        ]);

        DB::table('face_profiles')->insert([
            'user_id' => $existingUser->id,
            'encrypted_descriptor' => 'invalid-old-ciphertext',
            'is_active' => true,
            'failed_attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $newDescriptor = array_fill(0, 128, 1.0);

        $response = $this->post('/register', [
            'first_name' => 'New',
            'last_name' => 'Customer',
            'email' => 'unreadable-face@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'face_descriptor' => $newDescriptor,
            'face_consent' => '1',
        ]);

        $user = User::where('email', 'unreadable-face@example.com')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->face_verified);

        $this->assertDatabaseHas('face_profiles', [
            'user_id' => $existingUser->id,
            'encrypted_descriptor' => 'invalid-old-ciphertext',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('face_profiles', [
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
