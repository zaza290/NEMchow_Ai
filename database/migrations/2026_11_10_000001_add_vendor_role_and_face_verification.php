<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds everything the dedicated Vendor dashboard and the face-recognition
 * registration/login flow need:
 *
 *   1. Widens `users_role_check` so the new `vendor` role is allowed
 *      (existing `vendor_admin` rows keep working).
 *   2. Adds `users.is_active`   - lets admins enable/disable any account.
 *   3. Adds `users.face_verified` - true once a face descriptor is enrolled.
 *   4. Adds `stores.opening_hours` - free-text opening hours for the vendor
 *      store-profile screen.
 *   5. Creates `face_profiles` - stores ONLY the encrypted face descriptor
 *      (never a raw image) plus a few audit columns.
 */
return new class extends Migration
{
    /** Roles written by the application after this migration. */
    private array $roles = ['student', 'faculty', 'admin', 'user', 'vendor_admin', 'vendor'];

    /** Roles allowed before `vendor` was introduced. */
    private array $previousRoles = ['student', 'faculty', 'admin', 'user', 'vendor_admin'];

    public function up(): void
    {
        // 1. Widen the role check constraint (PostgreSQL only).
        $this->replaceRoleCheck($this->roles);

        // 2. Account flags.
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('users', 'face_verified')) {
                $table->boolean('face_verified')->default(false);
            }
        });

        // 3. Opening hours for the vendor store profile.
        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'opening_hours')) {
                $table->string('opening_hours')->nullable();
            }
        });

        // 4. Face profiles (encrypted descriptor only - no raw images).
        if (! Schema::hasTable('face_profiles')) {
            Schema::create('face_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->text('encrypted_descriptor');
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_verified_at')->nullable();
                $table->unsignedSmallInteger('failed_attempts')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('face_profiles');

        Schema::table('stores', function (Blueprint $table) {
            if (Schema::hasColumn('stores', 'opening_hours')) {
                $table->dropColumn('opening_hours');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $columns = array_filter(
                ['is_active', 'face_verified'],
                fn ($column) => Schema::hasColumn('users', $column)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        // Restore the previous constraint, but never silently rewrite data.
        if (DB::getDriverName() === 'pgsql'
            && DB::table('users')->whereNotIn('role', $this->previousRoles)->exists()) {
            throw new RuntimeException(
                'Cannot roll back: some user rows still use the `vendor` role. Reassign them first.'
            );
        }

        $this->replaceRoleCheck($this->previousRoles);
    }

    private function replaceRoleCheck(array $roles): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $list = implode(', ', array_map(fn (string $role) => "'".$role."'", $roles));

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ({$list}))");
    }
};
