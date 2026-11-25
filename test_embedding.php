<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\EmbeddingService;

try {
    $service = app(EmbeddingService::class);

    $text = "CampusBite AI helps NEMSU students find campus food and place orders.";

    $embedding = $service->embed($text);

    echo "Hugging Face embedding test successful!\n";
    echo "Number of embedding values: " . count($embedding) . "\n";
    echo "First 5 values:\n";

    print_r(array_slice($embedding, 0, 5));

} catch (Throwable $e) {
    echo "ERROR:\n";
    echo $e->getMessage() . "\n";
}