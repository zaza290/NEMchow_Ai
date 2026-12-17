<?php

namespace Tests\Unit;

use App\Services\ChatIntentClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChatIntentClassifierTest extends TestCase
{
    #[DataProvider('intentExamples')]
    public function test_intents_are_classified_in_english_filipino_and_bisaya(string $message, string $intent): void
    {
        $this->assertSame($intent, app(ChatIntentClassifier::class)->classify($message)['intent'], $message);
    }

    public static function intentExamples(): array
    {
        return [
            ['hello', 'greeting'],
            ['Good morning!', 'greeting'],
            ['Good afternoon', 'greeting'],
            ['Good evening', 'greeting'],
            ['Hello po!', 'greeting'],
            ['Kumusta po!', 'greeting'],
            ['Kamusta', 'greeting'],
            ['Maayong buntag', 'greeting'],
            ['Maayong hapon', 'greeting'],
            ['Maayong gabii', 'greeting'],
            ['What is an algorithm?', 'programming_help'],
            ['Explain photosynthesis', 'general_knowledge'],
            ['What food is available?', 'live_menu'],
            ['What is the price of chicken rice in Store A?', 'live_menu'],
            ['Which store sells chicken rice?', 'live_menu'],
            ['Does Campus Cafe offer siomai?', 'live_menu'],
            ['Ano ang available na pagkain?', 'live_menu'],
            ['Unsa nga pagkaon ang available?', 'live_menu'],
            ['List of stores', 'store_directory'],
            ['List all stores in NEMSU.', 'store_directory'],
            ['What stores are available here?', 'store_directory'],
            ['Show me all the vendors.', 'store_directory'],
            ['Please provide me the name of all the stores here in NEMSU.', 'store_directory'],
            ['Where are the stores?', 'store_directory'],
            ['Anong mga tindahan ang bukas?', 'store_directory'],
            ['Saan ang mga tindahan?', 'store_directory'],
            ['Asa nga tindahan ko makapalit?', 'store_directory'],
            ['Asa ang mga tindahan?', 'store_directory'],
            ['Unsa nga mga tindahan naa sa NEMSU?', 'store_directory'],
            ['Ilista ang mga tindahan sa NEMSU.', 'store_directory'],
            ['Anong mga store ang meron sa NEMSU?', 'store_directory'],
            ['What can I buy with ₱50?', 'budget_recommendation'],
            ['Ano ang mabibili ko sa 50 pesos?', 'budget_recommendation'],
            ['Unsa akong mapalit sa 50 pesos?', 'budget_recommendation'],
            ['How do I order food?', 'ordering_help'],
            ['Paano umorder ng pagkain?', 'ordering_help'],
            ['Unsaon pag order og pagkaon?', 'ordering_help'],
            ['Where is my order?', 'private_order_lookup'],
            ['Nasaan ang aking order?', 'private_order_lookup'],
            ['Asa na akong order?', 'private_order_lookup'],
            ['How can I pay with GCash?', 'payment_help'],
            ['Paano magbayad?', 'payment_help'],
            ['Unsaon pagbayad?', 'payment_help'],
            ['What are delivery options?', 'delivery_help'],
            ['May delivery ba?', 'delivery_help'],
            ['Pwede ba ihatod?', 'delivery_help'],
            ['How does NEMChow work?', 'nemchow_faq'],
            ['Paano gamitin ang NEMChow account?', 'nemchow_faq'],
            ['Unsa ang NEMChow platform?', 'nemchow_faq'],
            ['What is this application?', 'application_identity'],
            ['Can you introduce this app to me?', 'application_identity'],
            ['What does NEMSU stand for?', 'campus_information'],
            ['What does NEMSU mean?', 'campus_information'],
            ['What is the meaning of NEMSU?', 'campus_information'],
            ['What is NEMSU?', 'campus_information'],
            ['NEMSU full name', 'campus_information'],
            ['Ano ang ibig sabihin ng NEMSU?', 'campus_information'],
            ['Unsa ang pasabot sa NEMSU?', 'campus_information'],
            ['Unsa ni nga app?', 'application_identity'],
            ['Ano ang purpose ng application na ito?', 'application_identity'],
            ['What can I do here?', 'application_features'],
            ['What can I do in this app?', 'application_features'],
            ['What can customers do?', 'application_features'],
            ['How do I check my orders?', 'customer_account_help'],
            ['How does multi-store ordering work?', 'ordering_help'],
            ['How does checkout work?', 'ordering_help'],
            ['Ano ang mga feature ng app?', 'application_features'],
            ['Which store has the highest rating?', 'store_ratings'],
            ['Aling store ang may pinakamataas na rating?', 'store_ratings'],
            ['Unsa nga tindahan ang pinakataas og rating?', 'store_ratings'],
            ['What are this store opening hours?', 'store_information'],
            ['How do I manage my account settings?', 'customer_account_help'],
            ['How can I manage my vendor inventory?', 'vendor_help'],
            ['What can an administrator manage?', 'administrator_help'],
            ['How do I write a Python function?', 'programming_help'],
            ['Explain photosynthesis in Filipino', 'general_knowledge'],
            ['Does NEMSU Tandag offer BS Computer Science?', 'campus_information'],
            ['Is BS Computer Science available at NEMSU Tandag?', 'campus_information'],
            ['Which programs are available at Tandag?', 'campus_information'],
            ['May Bachelor of Science in Computer Science ba sa NEMSU Tandag?', 'campus_information'],
            ['Naa ba ang Bachelor of Science in Computer Science sa NEMSU Tandag?', 'campus_information'],
            ['May BS Biology ba sa NEMSU Tandag?', 'campus_information'],
            ['Naa ba ang BS Psychology sa NEMSU Tandag?', 'campus_information'],
            ['What is the mission of NEMSU?', 'campus_information'],
            ['Ano ang misyon ng NEMSU?', 'campus_information'],
            ['Unsa ang bisyon sa NEMSU?', 'campus_information'],
            ['List all programs at Tandag.', 'campus_information'],
            ["What is NEMSU's address?", 'campus_information'],
            ['Asa dapit ang NEMSU Main Campus?', 'campus_information'],
            ['Saan matatagpuan ang NEMSU Tandag?', 'campus_information'],
            ['NEMSU', 'general_knowledge'],
            ['campus', 'general_knowledge'],
            ['program', 'general_knowledge'],
            ['What food is available at NEMSU Tandag?', 'live_menu'],
            ['What is available at NEMSU Tandag?', 'live_menu'],
            ['What food is available today?', 'live_menu'],
            ['Which menu items are in stock?', 'live_menu'],
            ['What food is available at Double G?', 'live_menu'],
            ['Available ba ang siomai?', 'live_menu'],
            ['Show me all stores at the Tandag campus.', 'store_directory'],
            ['What can I buy for 50 pesos at NEMSU Tandag?', 'budget_recommendation'],
            ['Where is my order at NEMSU Tandag?', 'private_order_lookup'],
            ['How do I order food at Tandag?', 'ordering_help'],
            ['How can I pay at the campus?', 'payment_help'],
            ['What are delivery options at NEMSU?', 'delivery_help'],
            ['How do I change my delivery address?', 'delivery_help'],
            ['Where can I enter my delivery address?', 'delivery_help'],
            ['Unsaon pag-update sa akong delivery address?', 'delivery_help'],
        ];
    }

    public function test_budget_is_extracted_from_currency_and_language_examples(): void
    {
        $this->assertSame(50.0, app(ChatIntentClassifier::class)->classify('Ano ang mabibili ko sa 50 pesos?')['budget']);
        $this->assertSame(50.0, app(ChatIntentClassifier::class)->classify('What can I buy with ₱50?')['budget']);
    }
}
