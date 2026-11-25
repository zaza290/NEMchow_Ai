<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Knowledge base used by the NEMChow AI RAG pipeline.
     *
     * The table already exists in the deployed database (created manually),
     * so this migration is idempotent: it only creates what is missing.
     */
    public function up(): void
    {
        if (!Schema::hasTable('rag_documents')) {
            Schema::create('rag_documents', function (Blueprint $table) {
                $table->id();
                $table->string('document_id')->nullable();
                $table->string('type')->default('faq');
                $table->text('question')->nullable();
                $table->text('content');
                $table->string('source')->nullable();
                $table->timestamps();
            });
        }

        // pgvector is PostgreSQL-specific. SQLite tests and local deployments
        // keep the table usable without the semantic embedding column.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

            if (! Schema::hasColumn('rag_documents', 'embedding')) {
                DB::statement('ALTER TABLE rag_documents ADD COLUMN embedding vector(384)');
            }
        } elseif (! Schema::hasColumn('rag_documents', 'embedding')) {
            Schema::table('rag_documents', function (Blueprint $table) {
                $table->text('embedding')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: dropping the knowledge base would destroy data
        // that is not reproducible from migrations alone.
    }
};
