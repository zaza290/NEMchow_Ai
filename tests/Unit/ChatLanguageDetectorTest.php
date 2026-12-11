<?php

namespace Tests\Unit;

use App\Services\ChatLanguageDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChatLanguageDetectorTest extends TestCase
{
    #[DataProvider('languageExamples')]
    public function test_detects_customer_language_separately_from_intent(string $message, ?string $language): void
    {
        $this->assertSame($language, app(ChatLanguageDetector::class)->detect($message));
    }

    public static function languageExamples(): array
    {
        return [
            ['Unsa nga mga tindahan naa sa NEMSU?', 'ceb'],
            ['Unsa nga pagkaon ang available karon?', 'ceb'],
            ['Pila akong mapalit sa 50 pesos?', 'ceb'],
            ['Unsa ang algorithm?', 'ceb'],
            ['Asa na akong order?', 'ceb'],
            ['Anong mga tindahan ang meron sa NEMSU?', 'fil'],
            ['Anong pagkain ang available ngayon?', 'fil'],
            ['Ano ang mabibili ko sa 50 pesos?', 'fil'],
            ['Ano ang algorithm?', 'fil'],
            ['What stores are available in NEMSU?', 'en'],
            ['What food is available?', 'en'],
            ['What can I buy with 50 pesos?', 'en'],
            ['What is an algorithm?', 'en'],
            ['Unsa nga food ang available?', 'ceb'],
            ['Anong food ang available ngayon?', 'fil'],
            ['Kumusta', 'fil'],
            ['Maayong buntag', 'ceb'],
            ['Good morning', 'en'],
            ['Good afternoon', 'en'],
            ['Good evening', 'en'],
            ['Hello po!', 'fil'],
            ['Pwede ba GCash?', 'fil'],
            ['Ngano dili ko makabayad gamit ang GCash?', 'ceb'],
            ['Hello', null],
        ];
    }
}
