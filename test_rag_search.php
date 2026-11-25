<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$searchService = $app->make(\App\Services\RagSearchService::class);

$question = "Unsaon pag-order ug pagkaon?";

$results = $searchService->search($question);

echo "Student question: {$question}" . PHP_EOL;
echo PHP_EOL;
echo "Search results:" . PHP_EOL;

foreach ($results as $result) {
    echo "ID: " . $result['document_id'] . PHP_EOL;
    echo "Question: " . $result['question'] . PHP_EOL;
    echo "Content: " . $result['content'] . PHP_EOL;
    echo "Similarity: " . round($result['similarity'], 4) . PHP_EOL;
    echo "------------------------" . PHP_EOL;
}