<?php

namespace App\Services\AI\Contracts;

interface LlmProvider
{
    public function provider(): string;

    public function complete(string $prompt): string;

    public function isAvailable(): bool;
}