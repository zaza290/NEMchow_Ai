
    <?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
        public function up(): void
        {
            if (!Schema::hasTable('notifications')) {
                return;
            }

            if (!Schema::hasColumn('notifications', 'type')) {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->string('type')->nullable();
                });
            }

            if (!Schema::hasColumn('notifications', 'notifiable_type')) {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->string('notifiable_type')->nullable();
                });
            }

            if (!Schema::hasColumn('notifications', 'notifiable_id')) {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->unsignedBigInteger('notifiable_id')->nullable();
                });
            }

            if (!Schema::hasColumn('notifications', 'data')) {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->text('data')->nullable();
                });
            }

            if (!Schema::hasColumn('notifications', 'read_at')) {
                Schema::table('notifications', function (Blueprint $table) {
                    $table->timestamp('read_at')->nullable();
                });
            }

            // Add the index using Laravel's schema builder.
            if (
        Schema::hasColumn('notifications', 'notifiable_type') &&
        Schema::hasColumn('notifications', 'notifiable_id') &&
        !Schema::hasIndex('notifications', 'notifications_notifiable_index')
    ) {
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(
                ['notifiable_type', 'notifiable_id'],
                'notifications_notifiable_index'
            );
        });
    }
        }

        public function down(): void
        {
            // Leave existing notifications intact when rolling back.
        }
    };
