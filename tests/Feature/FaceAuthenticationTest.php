<?php

namespace Tests\Feature;

use App\Models\FaceProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaceAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function descriptor(): array
    {
        return array_fill(0, 128, 0.0);
    }

    public function test_user_can_enroll_and_replace_an_invalid_old_descriptor(): void
    {
        $user = User::factory()->create([
            'face_verified' => false,
        ]);

        DB::table('face_profiles')->insert([
            'user_id' => $user->id,
            'encrypted_descriptor' => 'invalid-old-ciphertext',
            'is_active' => true,
            'failed_attempts' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post('/face/enroll', [
            'descriptor' => $this->descriptor(),
            'consent' => 'yes',
        ]);

        $response->assertSessionHasNoErrors();

        $raw = DB::table('face_profiles')
            ->where('user_id', $user->id)
            ->value('encrypted_descriptor');

        $decrypted = json_decode(Crypt::decrypt($raw, false), true);

        $this->assertIsArray($decrypted);
        $this->assertCount(128, $decrypted);
        $this->assertTrue($user->fresh()->face_verified);

        $this->assertTrue(
            DB::table('face_profiles')
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->where('failed_attempts', 0)
                ->exists()
        );
    }

    public function test_face_login_skips_an_invalid_encrypted_descriptor_gracefully(): void
    {
        $user = User::factory()->create([
            'face_verified' => true,
            'is_active' => true,
        ]);

        DB::table('face_profiles')->insert([
            'user_id' => $user->id,
            'encrypted_descriptor' => 'invalid-old-ciphertext',
            'is_active' => true,
            'failed_attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/face-login/identify', [
            'descriptor' => $this->descriptor(),
        ])->assertSessionHasErrors('face');

        $this->assertGuest();
    }

    public function test_face_login_requires_confirmation_before_authenticating_a_unique_match(): void
    {
        $user = User::factory()->create([
            'face_verified' => true,
            'is_active' => true,
        ]);

        FaceProfile::create([
            'user_id' => $user->id,
            'encrypted_descriptor' => $this->descriptor(),
            'is_active' => true,
            'failed_attempts' => 0,
        ]);

        $this->post('/face-login/identify', [
            'descriptor' => $this->descriptor(),
        ])->assertRedirect(route('face.login.confirm'));

        $this->assertGuest();

        $this->get('/face-login/confirm')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Auth/FaceLogin')
                ->where('candidate.name', $user->full_name)
            );

        $this->assertGuest();

        $this->post('/face-login/confirm')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_face_login_rejects_multiple_matching_accounts(): void
    {
        $firstUser = User::factory()->create([
            'face_verified' => true,
            'is_active' => true,
        ]);

        $secondUser = User::factory()->create([
            'face_verified' => true,
            'is_active' => true,
        ]);

        foreach ([$firstUser, $secondUser] as $user) {
            FaceProfile::create([
                'user_id' => $user->id,
                'encrypted_descriptor' => $this->descriptor(),
                'is_active' => true,
                'failed_attempts' => 0,
            ]);
        }

        $this->post('/face-login/identify', [
            'descriptor' => $this->descriptor(),
        ])->assertSessionHasErrors('face');

        $this->assertGuest();
    }

    public function test_face_login_cancel_clears_the_pending_match(): void
    {
        $user = User::factory()->create([
            'face_verified' => true,
            'is_active' => true,
        ]);

        FaceProfile::create([
            'user_id' => $user->id,
            'encrypted_descriptor' => $this->descriptor(),
            'is_active' => true,
            'failed_attempts' => 0,
        ]);

        $this->post('/face-login/identify', [
            'descriptor' => $this->descriptor(),
        ])->assertRedirect(route('face.login.confirm'));

        $this->post('/face-login/cancel')
            ->assertRedirect(route('face.login'));

        $this->assertGuest();

        $this->get('/face-login/confirm')
            ->assertRedirect(route('face.login'));
    }

    public function test_new_face_descriptor_can_be_decrypted_by_the_model_cast(): void
    {
        $user = User::factory()->create();

        $profile = FaceProfile::create([
            'user_id' => $user->id,
            'encrypted_descriptor' => $this->descriptor(),
            'is_active' => true,
            'failed_attempts' => 0,
        ]);

        $this->assertCount(
            128,
            $profile->fresh()->encrypted_descriptor
        );
    }
}
