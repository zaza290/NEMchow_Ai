<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class RagSearchService
{
    public function __construct(
        private EmbeddingService $embeddingService
    ) {
    }

    /**
     * Retrieve the most relevant knowledge documents for a question.
     *
     * Returns an empty array (instead of throwing) when the embedding
     * service or the vector store is unavailable, so that the chat
     * experience can still fall back to live database data.
     */
    public function search(string $question, int $limit = 3): array
    {
        if (!Schema::hasTable('rag_documents')) {
            Log::warning('RAG search skipped: rag_documents table is missing.');

            return [];
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return $this->searchLexically($question, $limit);
        }

        try {
            // Generate an embedding for the student's question
            $embedding = $this->embeddingService->embed(
                $question,
                (int) config('services.ai.rag_timeout', 6)
            );

            // Convert the embedding array into PostgreSQL vector format
            $embeddingString = '[' . implode(',', $embedding) . ']';

            // Search for the most relevant knowledge documents
            $results = DB::select(
                'SELECT
                    document_id,
                    type,
                    question,
                    content,
                    source,
                    1 - (embedding <=> ?::vector) AS similarity
                FROM rag_documents
                ORDER BY embedding <=> ?::vector
                LIMIT ?',
                [
                    $embeddingString,
                    $embeddingString,
                    $limit,
                ]
            );

            return array_map(
                fn ($result) => (array) $result,
                $results
            );
        } catch (Throwable $e) {
            Log::warning('RAG search failed, continuing without knowledge context.', [
                'error' => $e->getMessage(),
            ]);

            return $this->searchLexically($question, $limit);
        }
    }

    /**
     * SQLite/MySQL do not provide pgvector similarity, so use a bounded
     * keyword search for the small curated FAQ dataset on those databases.
     */
    private function searchLexically(string $question, int $limit): array
    {
        $stopWords = [
            'about', 'after', 'are', 'can', 'does', 'for', 'from', 'have',
            'help', 'how', 'much', 'please', 'tell', 'that', 'the', 'this',
            'what', 'when', 'where', 'which', 'with', 'you', 'your',
        ];
        $tokens = array_values(array_diff(
            array_unique(array_filter(
                preg_split('/[^\p{L}\p{N}]+/u', Str::lower($question)) ?: [],
                fn (string $token) => mb_strlen($token) >= 3
            )),
            $stopWords
        ));

        if ($tokens === []) {
            return [];
        }

        $rows = DB::table('rag_documents')
            ->select('document_id', 'type', 'question', 'content', 'source')
            ->where(function ($query) use ($tokens) {
                foreach ($tokens as $token) {
                    $query->orWhere('question', 'LIKE', '%' . $token . '%')
                        ->orWhere('content', 'LIKE', '%' . $token . '%');
                }
            })
            ->limit(max($limit * 4, $limit))
            ->get();

        $ranked = $rows->map(function ($row) use ($tokens) {
            $question = Str::lower((string) $row->question);
            $content = Str::lower((string) $row->content);
            $score = 0;

            foreach ($tokens as $token) {
                $score += substr_count($question, $token) * 2;
                $score += substr_count($content, $token);
            }

            return ['score' => $score, 'document' => (array) $row];
        })->sortByDesc('score')->take($limit);

        return $ranked->pluck('document')->values()->all();
    }
}
