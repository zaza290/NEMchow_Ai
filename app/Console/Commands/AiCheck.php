<?php

namespace App\Console\Commands;

use App\Services\EmbeddingService;
use App\Services\LlmService;
use App\Services\RagSearchService;
use Illuminate\Console\Command;
use Throwable;

class AiCheck extends Command
{
    protected $signature = 'ai:check';

    protected $description = 'Verify the configured NEMChow AI providers (LLM + embeddings) and vector search';

    public function handle(LlmService $llm, EmbeddingService $embedding, RagSearchService $rag): int
    {
        $this->line('NEMChow AI — provider check');
        $this->newLine();

        $failed = false;

        // 1. Text generation
        $this->line('LLM provider: ' . $llm->provider());

        try {
            $answer = trim($llm->ask('Reply with the single word: OK'));
            $this->info('LLM: PASS — "' . mb_substr($answer, 0, 60) . '"');
        } catch (Throwable $e) {
            $failed = true;
            $this->error('LLM: FAIL — ' . $e->getMessage());
        }

        $this->newLine();

        // 2. Embeddings
        $this->line('Embedding provider: ' . $embedding->provider());

        $embedded = false;

        try {
            $vector = $embedding->embed('NEMChow AI health check');
            $embedded = true;
            $this->info('Embedding: PASS — ' . count($vector) . ' dimensions');
        } catch (Throwable $e) {
            $failed = true;
            $this->error('Embedding: FAIL — ' . $e->getMessage());
        }

        $this->newLine();

        // 3. End-to-end retrieval (embeddings + PostgreSQL pgvector)
        if (!$embedded) {
            $this->warn('Vector search: SKIPPED (embeddings unavailable)');
        } else {
            $results = $rag->search('How do I place an order?', 1);

            if ($results === []) {
                $this->warn('Vector search: no documents returned (rag_documents may be empty or stale).');
            } else {
                $this->info('Vector search: PASS — top similarity ' . round((float) $results[0]['similarity'], 4));
            }
        }

        $this->newLine();

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
