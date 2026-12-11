<?php

namespace App\Services;

class ChatLanguageDetector
{
    /** Return a detected language, or null when the message is ambiguous. */
    public function detect(string $message): ?string
    {
        $text = mb_strtolower(trim($message));
        if ($text === '') return null;

        $patterns = [
            'ceb' => [
                '/\b(unsa|unsay|asa|diin|pila|naa|karun|karon|akong|among|nabilin|abli|palihog|ihatod|mapalit|makapalit|pagkaon|maayong|ngano|makabayad)\b/u' => 4,
                '/\b(nga|man|ra|dili|ba|niya|nimo|kini|kana|og)\b/u' => 1,
            ],
            'fil' => [
                '/\b(anong|ano|saan|nasaan|ngayon|meron|magkano|mabibili|pagkain|tindahan|natitirang|abierto|sarado|paano|pwede|puwede|kumusta|kamusta|magandang)\b/u' => 3,
                '/\b(may|ba|po)\b/u' => 2,
                '/\b(ang|mga|sa|ko|mo|ito|iyan|dito|doon|ng|para|natin)\b/u' => 1,
            ],
            'en' => [
                '/\b(good morning|good afternoon|good evening)\b/u' => 2,
                '/\b(what|where|which|who|how|why|show|list|give|please|tell|explain|define|available|stores?|vendors?|food|buy|with|for|is|are|can|my|the|all|now)\b/u' => 1,
                '/\b(and|or|compare|versus|vs|offered|programs?|degrees?)\b/u' => 1,
            ],
            'es' => [
                '/\b(hola|gracias|donde|dónde|qué|cuánto|comida|tienda|por favor)\b/u' => 3,
            ],
        ];

        $scores = array_fill_keys(array_keys($patterns), 0);
        $firstCue = array_fill_keys(array_keys($patterns), PHP_INT_MAX);
        foreach ($patterns as $language => $groups) {
            foreach ($groups as $pattern => $weight) {
                if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                    $scores[$language] += count($matches[0]) * $weight;
                    $firstCue[$language] = min($firstCue[$language], $matches[0][0][1]);
                }
            }
        }

        $maximum = max($scores);
        if ($maximum < 2) return null;

        $leaders = array_keys(array_filter($scores, fn ($score) => $score === $maximum));
        if (count($leaders) === 1) return $leaders[0];

        usort($leaders, fn ($a, $b) => $firstCue[$a] <=> $firstCue[$b]);
        return $leaders[0];
    }
}
