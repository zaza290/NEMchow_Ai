<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

class StaticKnowledgeService
{
    /** @return array<int, array<string, mixed>> */
    public function byIds(array $ids): array
    {
        $wanted = array_fill_keys($ids, true);
        return array_values(array_filter($this->documents(), fn ($document) => isset($wanted[$document['id'] ?? ''])));
    }

    /** @return array<int, array<string, mixed>> */
    public function search(string $question, int $limit = 4): array
    {
        $tokens = $this->tokens($question);
        if (!$tokens) return [];

        $ranked = [];
        foreach ($this->documents() as $document) {
            $text = mb_strtolower(($document['question'] ?? '').' '.($document['content'] ?? ''));
            $score = 0;
            foreach ($tokens as $token) {
                $score += substr_count($text, $token) * (str_contains(mb_strtolower($document['question'] ?? ''), $token) ? 2 : 1);
            }
            if ($score > 0) $ranked[] = ['score' => $score, 'document' => $document];
        }

        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_map(fn ($entry) => $entry['document'], array_slice($ranked, 0, max(1, $limit)));
    }

    private function documents(): array
    {
        $path = resource_path('data/nemchow_knowledge.jsonl');
        if (!is_file($path) || !is_readable($path)) return [];

        try {
            $documents = [];
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $document = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                if (is_array($document) && !empty($document['id']) && !empty($document['content'])) $documents[] = $document;
            }
            return $documents;
        } catch (Throwable $exception) {
            Log::warning('NEMChow static knowledge file could not be read.', ['exception' => get_class($exception)]);
            return [];
        }
    }

    private function tokens(string $text): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text)) ?: [];
        $stopWords = ['ang', 'ano', 'asa', 'can', 'for', 'how', 'is', 'mga', 'nga', 'the', 'what', 'where', 'with', 'unsa'];
        return array_values(array_unique(array_filter($parts, fn ($token) => mb_strlen($token) >= 3 && !in_array($token, $stopWords, true))));
    }
}
