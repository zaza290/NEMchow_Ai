<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            if (!Schema::hasColumn('menu_items', 'daily_target_stock')) {
                $table->integer('daily_target_stock')->default(50)->after('price');
            }
            if (!Schema::hasColumn('menu_items', 'current_stock')) {
                $table->integer('current_stock')->default(50)->after('daily_target_stock');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['daily_target_stock', 'current_stock']);
        });
    }
};
