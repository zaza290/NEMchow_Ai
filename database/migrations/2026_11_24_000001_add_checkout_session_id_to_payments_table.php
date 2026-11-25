<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments') && ! Schema::hasColumn('payments', 'checkout_session_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->string('checkout_session_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'checkout_session_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropIndex(['checkout_session_id']);
                $table->dropColumn('checkout_session_id');
            });
        }
    }
};
