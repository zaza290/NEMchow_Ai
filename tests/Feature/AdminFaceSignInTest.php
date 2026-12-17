<?php

namespace Tests\Feature;

use App\Models\FaceProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminFaceSignInTest extends TestCase
{
    use RefreshDatabase;

    private function createFaceProfile(User $user, bool $active = true): void
    {
        FaceProfile::create([
            'user_id' => $user->id,
            'encrypted_descriptor' => array_fill(0, 128, 0.25),
            'is_active' => $active,
            'failed_attempts' => 0,
        ]);
    }

    public function test_admin_can_view_face_sign_in_accounts_without_biometric_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $student = User::factory()->create([
            'role' => 'student',
            'name' => 'Juan Student',
            'first_name' => 'Juan',
            'last_name' => 'Student',
        ]);

        $vendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Maria Vendor',
        ]);

        $this->createFaceProfile($student, true);
        $this->createFaceProfile($vendor, false);

        $this->actingAs($admin)
            ->get(route('admin.face-sign-in.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FaceSignIn/Index')
                ->where('stats.total', 2)
                ->where('stats.active', 1)
                ->where('stats.inactive', 1)
                ->has('profiles.data', 2)
                ->where('profiles.data', function ($data) use ($vendor, $student) {
                    $actual = collect($data)->pluck('email')->sort()->values()->all();
                    $expected = collect([$vendor->email, $student->email])->sort()->values()->all();

                    return $actual === $expected;
                })
            )
            ->assertDontSee('encrypted_descriptor')
            ->assertDontSee('failed_attempts');
    }

    public function test_admin_can_filter_face_sign_in_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $activeStudent = User::factory()->create([
            'role' => 'student',
            'name' => 'Active Student',
        ]);

        $inactiveVendor = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Inactive Vendor',
        ]);

        $this->createFaceProfile($activeStudent, true);
        $this->createFaceProfile($inactiveVendor, false);

        $this->actingAs($admin)
            ->get(route('admin.face-sign-in.index', [
                'search' => 'Active Student',
                'role' => 'student',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FaceSignIn/Index')
                ->where('filters.search', 'Active Student')
                ->where('filters.role', 'student')
                ->where('filters.status', 'active')
                ->has('profiles.data', 1)
                ->where('profiles.data.0.email', $activeStudent->email)
            );
    }

    public function test_guest_cannot_view_face_sign_in_management(): void
    {
        $this->get(route('admin.face-sign-in.index'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_view_face_sign_in_management(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('admin.face-sign-in.index'))
            ->assertRedirect(route('admin.forbidden'));
    }
}