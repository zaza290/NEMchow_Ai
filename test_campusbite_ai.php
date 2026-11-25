<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ragSearch = $app->make(\App\Services\RagSearchService::class);
$ollama = $app->make(\App\Services\OllamaService::class);

// Student's question
$question = "Can I cancel my order?";

// Step 1: Retrieve relevant knowledge from PostgreSQL
$context = $ragSearch->search($question, 3);

// Step 2: Generate an answer using the local LLM
$answer = $ollama->generate($question, $context);

// Display the result
echo PHP_EOL;
echo "Retrieved knowledge:" . PHP_EOL;

foreach ($context as $item) {
    echo "----------------------------------" . PHP_EOL;
    echo "Question: " . $item['question'] . PHP_EOL;
    echo "Content: " . $item['content'] . PHP_EOL;
    echo "Similarity: " . $item['similarity'] . PHP_EOL;
}

echo PHP_EOL;
echo "CampusBite AI response:" . PHP_EOL;
echo $answer . PHP_EOL;