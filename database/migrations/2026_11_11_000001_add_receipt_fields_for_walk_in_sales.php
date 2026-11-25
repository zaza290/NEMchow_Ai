<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Walk-in POS receipts need a few extra columns:
 *
 *   - orders.receipt_number : a sequential, per-store counter
 *                             (unique together with store_id; NULL for the
 *                             online orders that keep using order_number).
 *   - orders.cashier_id     : the vendor who rang the sale up, so a later
 *                             reprint always shows the original cashier.
 *   - payments.amount_tendered / payments.change_due : the cash handed over
 *                             and the change given, printed on cash receipts.
 *
 * Every step is guarded so the migration is safe to re-run and works on both
 * PostgreSQL (local/production) and the SQLite database used by the tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'receipt_number')) {
                $table->unsignedInteger('receipt_number')->nullable()->after('order_number');
            }
            if (! Schema::hasColumn('orders', 'cashier_id')) {
                $table->foreignId('cashier_id')->nullable()->after('user_id')->constrained('users')->onDelete('set null');
            }
        });

        if (! $this->hasIndex('orders', 'orders_store_id_receipt_number_unique')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unique(['store_id', 'receipt_number'], 'orders_store_id_receipt_number_unique');
            });
        }

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'amount_tendered')) {
                $table->decimal('amount_tendered', 12, 2)->nullable()->after('amount');
            }
            if (! Schema::hasColumn('payments', 'change_due')) {
                $table->decimal('change_due', 12, 2)->nullable()->after('amount_tendered');
            }
        });
    }

    public function down(): void
    {
        if ($this->hasIndex('orders', 'orders_store_id_receipt_number_unique')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropUnique('orders_store_id_receipt_number_unique');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'cashier_id')) {
                $table->dropConstrainedForeignId('cashier_id');
            }
            if (Schema::hasColumn('orders', 'receipt_number')) {
                $table->dropColumn('receipt_number');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            $columns = array_filter(
                ['amount_tendered', 'change_due'],
                fn ($column) => Schema::hasColumn('payments', $column)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($index) => $index['name'] === $name);
    }
};
