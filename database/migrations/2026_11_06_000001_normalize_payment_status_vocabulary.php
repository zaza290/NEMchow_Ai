<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The two payments migrations that were committed disagree on the `status`
 * vocabulary (`verified/rejected` vs `paid/failed`) and only the older one
 * ever ran, so the live database only accepts `pending|verified|rejected`.
 * The application is standardised on `pending|paid|failed`
 * (see App\Models\Payment and config/payments.php), which made every write of
 * `paid`/`failed` fail with a PostgreSQL check-constraint violation.
 *
 * This migration rewrites existing rows and widens both check constraints.
 * The old constraint MUST be dropped before the rows are rewritten, otherwise
 * the UPDATE itself violates the constraint it is trying to migrate away from.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }

        // --- payments.status : pending | verified | rejected  ->  pending | paid | failed
        $this->dropCheckConstraint('payments', 'status');
        DB::table('payments')->where('status', 'verified')->update(['status' => 'paid']);
        DB::table('payments')->where('status', 'rejected')->update(['status' => 'failed']);
        $this->addCheckConstraint('payments', 'status', ['pending', 'paid', 'failed']);

        // --- orders.payment_status : unpaid | paid  ->  unpaid | paid | failed
        if (Schema::hasTable('orders')) {
            $this->dropCheckConstraint('orders', 'payment_status');
            $this->addCheckConstraint('orders', 'payment_status', ['unpaid', 'paid', 'failed']);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }

        $this->dropCheckConstraint('payments', 'status');
        DB::table('payments')->where('status', 'paid')->update(['status' => 'verified']);
        DB::table('payments')->where('status', 'failed')->update(['status' => 'rejected']);
        $this->addCheckConstraint('payments', 'status', ['pending', 'verified', 'rejected']);
    }

    /**
     * Drop whichever CHECK constraint guards `$table.$column`.
     * No-op on drivers without such constraints (e.g. MySQL/SQLite).
     */
    private function dropCheckConstraint(string $table, string $column): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $constraints = DB::select(
            "SELECT c.conname, pg_get_constraintdef(c.oid) AS definition
             FROM pg_constraint c
             JOIN pg_class t ON t.oid = c.conrelid
             WHERE t.relname = ? AND c.contype = 'c'",
            [$table]
        );

        foreach ($constraints as $constraint) {
            if (str_contains($constraint->definition, $column)) {
                DB::statement(sprintf('ALTER TABLE %s DROP CONSTRAINT "%s"', $table, $constraint->conname));
            }
        }
    }

    /**
     * Re-create the CHECK constraint for `$table.$column` with the given values.
     */
    private function addCheckConstraint(string $table, string $column, array $allowed): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $list = implode(', ', array_map(fn ($value) => "'" . $value . "'", $allowed));

        DB::statement(sprintf(
            'ALTER TABLE %s ADD CONSTRAINT %s_%s_check CHECK (%s IN (%s))',
            $table,
            $table,
            $column,
            $column,
            $list
        ));
    }
};
