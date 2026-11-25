<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_list_searches_full_name_and_has_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'role' => 'student',
            'name' => 'Legacy Username',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
        ]);
        User::factory()->create([
            'role' => 'student',
            'name' => 'Student Without Names',
            'first_name' => null,
            'last_name' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Juan Dela Cruz']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.full_name', 'Juan Dela Cruz')
            );

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Student Without Names']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.full_name', 'Student Without Names')
            );
    }
}
