<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = new \App\Services\EmbeddingService();

$embedding = $service->embed(
    'CampusBite AI helps NEMSU students find campus food and place orders.'
);

echo "Embedding generated successfully!" . PHP_EOL;
echo "Dimensions: " . count($embedding) . PHP_EOL;
echo "First 5 values:" . PHP_EOL;

print_r(array_slice($embedding, 0, 5));