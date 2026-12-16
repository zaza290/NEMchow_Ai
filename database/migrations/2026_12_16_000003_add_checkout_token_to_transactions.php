<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transactions', 'checkout_token')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->uuid('checkout_token')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'checkout_token')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropUnique(['checkout_token']);
                $table->dropColumn('checkout_token');
            });
        }
    }
};
