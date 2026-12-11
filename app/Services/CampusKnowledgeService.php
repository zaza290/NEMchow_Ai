<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use JsonException;

/** Read-only lexical retrieval over the separately curated Tandag dataset. */
class CampusKnowledgeService
{
    private const MINIMUM_CONFIDENCE = 0.48;
    private const MINIMUM_MATCH_WEIGHT = 1.5;

    private const STOP_WORDS = [
        'a', 'about', 'all', 'an', 'and', 'are', 'at', 'ba', 'can', 'campus', 'complete',
        'does', 'for', 'from', 'full', 'have', 'how', 'in', 'is', 'list', 'mga', 'nemsu',
        'of', 'official', 'offered', 'offers', 'on', 'or', 'please', 'program', 'programs',
        'school', 'show', 'tell', 'the', 'this', 'to', 'university', 'what', 'when', 'where',
        'which', 'with', 'you', 'your', 'unsa', 'ang', 'asa', 'sa', 'ng', 'ng mga', 'may',
        'po', 'ba', 'sa', 'nga', 'og', 'ni', 'na', 'is', 'does', 'at', 'for', 'tandag',
    ];

    public function __construct(private ?string $path = null)
    {
    }

    /**
     * Return the single best unambiguous record, or null when evidence is weak.
     *
     * @return array{record: array<string, mixed>, confidence: float, matched_keyword: string}|null
     */
    public function search(string $question): ?array
    {
        $records = $this->records();
        if ($records === []) {
            return null;
        }

        if ($this->isMultipleProgramQuestionIn($question, $records)) {
            return null;
        }

        if (preg_match('/\b(main campus|main-campus)\b/u', mb_strtolower($question))
            && preg_match('/\b(where|what|location|address|asa|saan|nasaan|matatagpuan|dapit)\b/u', mb_strtolower($question))) {
            foreach ($records as $record) {
                if (($record['category'] ?? null) === 'campuses'
                    && str_contains(mb_strtolower($record['topic']), 'main campus')) {
                    return [
                        'record' => $record,
                        'confidence' => 1.0,
                        'matched_keyword' => $record['topic'],
                    ];
                }
            }
        }

        $facilityLocationQuestion = preg_match('/\b(board\s*room|boardroom|administration building)\b/u', mb_strtolower($question))
            && preg_match('/\b(where|what|location|located|locate|address|find|asa|saan|nasaan|matatagpuan|dapit)\b/u', mb_strtolower($question));
        if ($facilityLocationQuestion) {
            foreach ($records as $record) {
                if (($record['category'] ?? null) === 'campus_facilities'
                    && str_contains(mb_strtolower($record['topic']), 'university board room')) {
                    return [
                        'record' => $record,
                        'confidence' => 1.0,
                        'matched_keyword' => $record['topic'],
                    ];
                }
            }
        }

        $queryTokens = $this->tokensForQuestion($question);
        if ($queryTokens === []) {
            return $this->exactQuestionMatch($question, $records);
        }

        $documentFrequency = [];
        foreach ($records as $record) {
            foreach (array_unique($this->tokens($this->searchableText($record))) as $token) {
                $documentFrequency[$token] = ($documentFrequency[$token] ?? 0) + 1;
            }
        }

        $queryWeights = [];
        foreach ($queryTokens as $token) {
            $queryWeights[$token] = $this->weight($token, $documentFrequency, count($records));
        }
        $totalWeight = array_sum($queryWeights);
        if ($totalWeight <= 0) {
            return null;
        }

        $ranked = [];
        foreach ($records as $record) {
            $recordTokens = array_unique($this->tokens($this->searchableText($record)));
            $matchedWeight = 0.0;
            foreach ($queryWeights as $token => $weight) {
                if (in_array($token, $recordTokens, true)) {
                    $matchedWeight += $weight;
                }
            }

            $confidence = $matchedWeight / $totalWeight;
            if ($matchedWeight < self::MINIMUM_MATCH_WEIGHT || $confidence < self::MINIMUM_CONFIDENCE) {
                continue;
            }

            $matchedKeyword = $this->bestMatchedPhrase($question, $record);
            $ranked[] = [
                'record' => $record,
                'confidence' => $confidence,
                'matched_keyword' => $matchedKeyword,
                'matched_weight' => $matchedWeight,
            ];
        }

        usort($ranked, fn (array $a, array $b) => $b['matched_weight'] <=> $a['matched_weight']);
        if ($ranked === []) {
            return null;
        }

        // Compare normalized confidence, rather than raw IDF sums, so longer
        // questions cannot make a small relative difference look decisive.
        if (isset($ranked[1]) && ($ranked[0]['confidence'] - $ranked[1]['confidence']) < 0.15) {
            return null;
        }

        unset($ranked[0]['matched_weight']);
        return $ranked[0];
    }

    /** Whether a question names more than one distinct academic program. */
    public function isMultipleProgramQuestion(string $question): bool
    {
        return $this->isMultipleProgramQuestionIn($question, $this->records());
    }

    private function isMultipleProgramQuestionIn(string $question, array $records): bool
    {
        $questionTokens = array_fill_keys($this->tokens($question), true);
        if ($questionTokens === []) {
            return false;
        }

        $boilerplate = ['bachelor', 'batsilyer', 'science', 'arts', 'art', 'business', 'administration', 'major', 'management', 'general', 'availability', 'tandag', 'nemsu'];
        $matchedPrograms = 0;
        foreach ($records as $record) {
            if (($record['category'] ?? null) !== 'academic_programs') {
                continue;
            }

            $label = preg_replace('/\s+availability at Tandag$/iu', '', $record['topic']) ?? $record['topic'];
            $aliases = preg_split('/\s*\/\s*/u', $label) ?: [];
            foreach ($aliases as $alias) {
                $specificTokens = array_values(array_diff($this->tokens($alias), $boilerplate));
                if (array_intersect($specificTokens, array_keys($questionTokens)) !== []) {
                    $matchedPrograms++;
                    break;
                }
            }
        }

        return $matchedPrograms > 1;
    }

    /** @return array<int, array<string, mixed>> */
    private function records(): array
    {
        $path = $this->path ?? resource_path('data/campus_knowledge_proposed.jsonl');
        if (!is_file($path) || !is_readable($path)) {
            return [];
        }

        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return [];
        }

        $records = [];
        foreach ($lines as $lineNumber => $line) {
            try {
                $record = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                Log::warning('Malformed campus knowledge JSONL record skipped.', ['line' => $lineNumber + 1]);
                continue;
            }

            if (!$this->isValidRecord($record)) {
                Log::warning('Invalid campus knowledge record skipped.', ['line' => $lineNumber + 1]);
                continue;
            }

            $records[] = $record;
        }

        return $records;
    }

    private function isValidRecord(mixed $record): bool
    {
        if (!is_array($record)) {
            return false;
        }

        foreach (['topic', 'answer', 'category', 'source_url', 'verified_at', 'verification_status'] as $field) {
            if (!isset($record[$field]) || !is_string($record[$field]) || trim($record[$field]) === '') {
                return false;
            }
        }

        $host = strtolower((string) parse_url($record['source_url'], PHP_URL_HOST));
        if (!filter_var($record['source_url'], FILTER_VALIDATE_URL)
            || strtolower((string) parse_url($record['source_url'], PHP_URL_SCHEME)) !== 'https'
            || ($host !== 'nemsu.edu.ph' && !str_ends_with($host, '.nemsu.edu.ph'))
            || !isset($record['keywords']) || !is_array($record['keywords']) || $record['keywords'] === []) {
            return false;
        }

        foreach ($record['keywords'] as $keyword) {
            if (!is_string($keyword) || trim($keyword) === '') {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, string> */
    private function tokens(string $text): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text)) ?: [];
        $stopWords = self::STOP_WORDS;

        return array_values(array_unique(array_filter($parts, fn (string $token) =>
            mb_strlen($token) >= 3 && !in_array($token, $stopWords, true)
        )));
    }

    /** Add only narrow location synonyms so Filipino/Bisaya campus wording can match. */
    private function tokensForQuestion(string $question): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($question)) ?: [];
        $hasMainCampus = preg_match('/\b(main campus|main-campus)\b/u', mb_strtolower($question)) === 1;
        $locationWords = ['where', 'asa', 'nasaan', 'saan', 'matatagpuan', 'dapit', 'lokasyon', 'location'];
        $mapped = [];
        foreach ($parts as $part) {
            if (in_array($part, $locationWords, true)) {
                $mapped[] = $hasMainCampus ? 'main' : 'address';
            } elseif ($part === 'boardroom') {
                $mapped[] = 'board room';
            } elseif ($part === 'misyon') {
                $mapped[] = 'mission';
            } elseif ($part === 'bisyon') {
                $mapped[] = 'vision';
            } else {
                $mapped[] = $part;
            }
        }

        return $this->tokens(implode(' ', $mapped));
    }

    private function weight(string $token, array $documentFrequency, int $recordCount): float
    {
        $frequency = $documentFrequency[$token] ?? 0;
        return log(($recordCount + 1) / ($frequency + 1)) + 1;
    }

    private function searchableText(array $record): string
    {
        return $record['topic'].' '.implode(' ', $record['keywords']).' '.$record['answer'];
    }

    private function bestMatchedPhrase(string $question, array $record): string
    {
        $questionTokens = $this->tokensForQuestion($question);
        $phrases = array_merge([$record['topic']], $record['keywords']);
        $best = '';
        $bestCount = 0;
        foreach ($phrases as $phrase) {
            $overlap = count(array_intersect($questionTokens, $this->tokens($phrase)));
            if ($overlap > $bestCount) {
                $best = $phrase;
                $bestCount = $overlap;
            }
        }

        return $best;
    }

    private function exactQuestionMatch(string $question, array $records): ?array
    {
        $normalizedQuestion = $this->normalizePhrase($question);
        if ($normalizedQuestion === '' || !preg_match('/\b(what|who|where|when|unsa|ano|saan|nasaan|kailan)\b/u', $normalizedQuestion)) {
            return null;
        }

        $matches = [];
        foreach ($records as $record) {
            foreach (array_merge([$record['topic']], $record['keywords']) as $phrase) {
                if ($normalizedQuestion === $this->normalizePhrase($phrase)) {
                    $matches[] = ['record' => $record, 'confidence' => 1.0, 'matched_keyword' => $phrase];
                    break;
                }
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function normalizePhrase(string $text): string
    {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)) ?? '');
    }
}
