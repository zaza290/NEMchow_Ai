<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The roles the application code actually writes.
     *
     *   student      - default NEMSU student account (Google/self registration)
     *   faculty      - NEMSU faculty account
     *   admin        - system administrator
     *   user         - generic customer (Breeze registration + POS walk-in customer)
     *   vendor_admin - canteen / store operator
     *
     * The original `create_users_table` migration only allowed
     * ['student', 'faculty', 'admin'], but the later multi-vendor migration
     * changed the column default to 'user' and the application writes
     * 'user' / 'vendor_admin'. On PostgreSQL that produced a CHECK violation
     * ("users_role_check"), so the constraint is widened here to match the code.
     *
     * NOTE: this migration does NOT rewrite any existing rows.
     */
    private array $roles = ['student', 'faculty', 'admin', 'user', 'vendor_admin'];

    /** The constraint as it existed before this migration. */
    private array $originalRoles = ['student', 'faculty', 'admin'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->dropRoleCheck();
        $this->addRoleCheck($this->roles);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Refuse to restore the narrow constraint while rows still use the
        // roles it does not allow, so that `migrate:rollback` never silently
        // rewrites user data. Resolve those rows manually first.
        $incompatible = DB::table('users')->whereNotIn('role', $this->originalRoles)->count();

        if ($incompatible > 0) {
            throw new RuntimeException(
                "Cannot roll back: {$incompatible} user row(s) still use roles outside ".
                '['.implode(', ', $this->originalRoles).']. Reassign them before rolling back.'
            );
        }

        $this->dropRoleCheck();
        $this->addRoleCheck($this->originalRoles);
    }

    private function dropRoleCheck(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
    }

    private function addRoleCheck(array $roles): void
    {
        $list = implode(', ', array_map(fn (string $role) => "'".$role."'", $roles));

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ({$list}))");
    }
};
