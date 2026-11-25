<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->unsignedInteger('current_stock')->default(0)->after('image');
            $table->string('status')->default('fresh')->after('current_stock');
            $table->date('expiration_date')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['current_stock', 'status', 'expiration_date']);
        });
    }
};
