<?php

namespace App\Console\Commands;

use App\Services\EmbeddingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Re-generate every rag_documents embedding with the currently configured
 * provider. Required after switching embedding providers: vectors from
 * different models are not comparable even when the dimensions match.
 */
class ReembedRagDocuments extends Command
{
    protected $signature = 'rag:reembed {--chunk=25}';

    protected $description = 'Re-generate rag_documents embeddings with the configured provider';

    public function handle(EmbeddingService $embedding): int
    {
        if (!Schema::hasTable('rag_documents')) {
            $this->error('rag_documents table not found.');

            return self::FAILURE;
        }

        $this->info('Embedding provider: ' . $embedding->provider());

        $total = DB::table('rag_documents')->count();

        if ($total === 0) {
            $this->warn('No documents to re-embed.');

            return self::SUCCESS;
        }

        $updated = 0;
        $failed = 0;

        DB::table('rag_documents')
            ->select('id', 'question', 'content')
            ->orderBy('id')
            ->chunkById((int) $this->option('chunk'), function ($rows) use ($embedding, &$updated, &$failed) {
                foreach ($rows as $row) {
                    $text = trim(($row->question ?? '') . "\n" . ($row->content ?? ''));

                    try {
                        $embeddingString = '[' . implode(',', $embedding->embed($text)) . ']';

                        DB::statement(
                            'UPDATE rag_documents SET embedding = ?::vector, updated_at = NOW() WHERE id = ?',
                            [$embeddingString, $row->id]
                        );

                        $updated++;
                        $this->line('Re-embedded document ' . $row->id);
                    } catch (Throwable $e) {
                        $failed++;
                        $this->error('Failed on document ' . $row->id . ': ' . $e->getMessage());
                        Log::error('RAG re-embed failed', [
                            'id' => $row->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        $this->newLine();
        $this->info("Re-embed complete. Updated: {$updated}; Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
