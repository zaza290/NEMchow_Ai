<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Update Users Table: Role consolidation
        // PostgreSQL's original enum CHECK must be removed before converting
        // student/faculty values to user. Later migrations recreate the wider CHECK.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        }
        // Note: SQLite doesn't support modifying ENUM directly, but since we are likely using MySQL/PostgreSQL
        // we'll use a raw query or change column. For broadest compatibility in this environment:
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->change();
        });

        // Migrate existing roles
        DB::table('users')->whereIn('role', ['student', 'faculty'])->update(['role' => 'user']);

        // 2. Update Stores Table: Add vendor_id
        Schema::table('stores', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('id')->constrained('users')->onDelete('set null');
        });

        // 3. Create Transactions Table
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('total_amount', 10, 2);
            $table->string('payment_method');
            $table->string('payment_status')->default('pending'); // pending, paid, failed
            $table->string('reference_number')->nullable();
            $table->timestamps();
        });

        // 4. Update Orders Table: Add transaction_id
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('transaction_id')->nullable()->after('user_id')->constrained('transactions')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('transaction_id');
        });

        Schema::dropIfExists('transactions');

        Schema::table('stores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->change();
        });
    }
};
