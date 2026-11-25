<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel's `foreignId()->constrained()` creates a FOREIGN KEY but, unlike
 * MySQL, PostgreSQL does NOT create an index for it. Several hot columns are
 * also filtered/sorted on every request (order status filters, the admin
 * dashboard's paid-revenue aggregates, the payments listing, cart lookups).
 * This migration adds the missing indexes so those queries stop doing
 * sequential scans as the tables grow.
 *
 * `CREATE INDEX IF NOT EXISTS` keeps it idempotent and safe to re-run.
 */
return new class extends Migration
{
    private array $targets = [
        'orders' => [
            ['status'],
            ['payment_status'],
            ['order_type'],
            ['created_at'],
            ['user_id'],
            ['store_id'],
            ['payment_status', 'created_at'],
        ],
        'payments' => [
            ['order_id'],
            ['status'],
            ['method'],
        ],
        'order_items' => [
            ['order_id'],
            ['menu_item_id'],
        ],
        'menu_items' => [
            ['is_available'],
            ['store_id'],
        ],
        'cart_items' => [
            ['user_id'],
            ['menu_item_id'],
        ],
        'waste_logs' => [
            ['date'],
            ['store_id'],
        ],
        'daily_store_sales' => [
            ['date'],
        ],
        'ratings' => [
            ['store_id'],
            ['order_id'],
        ],
        'transactions' => [
            ['user_id'],
        ],
        'users' => [
            ['role'],
            ['store_id'],
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->targets as $table => $columnSets) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columnSets as $columns) {
                $name = $this->indexName($table, $columns);
                $cols = implode('", "', $columns);

                DB::statement(sprintf(
                    'CREATE INDEX IF NOT EXISTS "%s" ON "%s" ("%s")',
                    $name,
                    $table,
                    $cols
                ));
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->targets as $table => $columnSets) {
            foreach ($columnSets as $columns) {
                DB::statement(sprintf('DROP INDEX IF EXISTS "%s"', $this->indexName($table, $columns)));
            }
        }
    }

    private function indexName(string $table, array $columns): string
    {
        return $table . '_' . implode('_', $columns) . '_index';
    }
};
