<?php

namespace Tests\Unit;

use App\Http\Controllers\AiChatController;
use App\Models\MenuItem;
use App\Services\BudgetRecommendationService;
use App\Services\CampusKnowledgeService;
use App\Services\ChatDataRepository;
use App\Services\ChatIntentClassifier;
use App\Services\ChatLanguageDetector;
use App\Services\LlmService;
use App\Services\PaymongoService;
use App\Services\PaymentAvailability;
use App\Services\PrivateOrderLookup;
use App\Services\RagSearchService;
use App\Services\StaticKnowledgeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class AiChatRoutingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // These routing tests verify the Laravel LlmService path.
        // Keep the Python gateway disabled so OS-level API keys
        // cannot bypass the mocked LlmService.
        config()->set('services.ai.python_gateway_url', null);
        config()->set('services.ai.python_api_key', null);
    }
    public function test_campus_answer_is_grounded_in_one_record_without_rag_or_llm(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $rag = Mockery::mock(RagSearchService::class);
        $rag->shouldNotReceive('search');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm, $rag)
            ->chat($this->request('Does NEMSU Tandag offer BS Computer Science?'))
            ->getData(true);

        $this->assertSame('campus_information', $payload['intent']);
        $this->assertStringContainsString('Bachelor of Science in Computer Science', $payload['answer']);
        $this->assertStringContainsString('https://nemsu.edu.ph/academics/academic-affairs/colleges/college-of-information-technology-education', $payload['answer']);
        $this->assertFalse($payload['meta']['rag']);
    }

    public function test_campus_answer_keeps_filipino_and_bisaya_framing_and_official_answer(): void
    {
        foreach ([
            ['May Bachelor of Science in Computer Science ba sa NEMSU Tandag?', 'auto', 'fil', 'Batay sa beripikadong rekord'],
            ['Naa ba ang Bachelor of Science in Computer Science sa NEMSU Tandag?', 'auto', 'ceb', 'Sumala sa beripikadong rekord'],
        ] as [$message, $requested, $expectedLanguage, $lead]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $rag = Mockery::mock(RagSearchService::class);
            $rag->shouldNotReceive('search');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm, $rag)
                ->chat($this->request($message, $requested))
                ->getData(true);

            $this->assertSame($expectedLanguage, $payload['meta']['language']);
            $this->assertStringContainsString($lead, $payload['answer']);
            $this->assertStringContainsString('Bachelor of Science in Computer Science', $payload['answer']);
            $this->assertStringContainsString($expectedLanguage === 'fil' ? 'Ayon sa opisyal na pahina' : 'Sumala sa opisyal nga panid', $payload['answer']);
            $this->assertStringContainsString($expectedLanguage === 'fil' ? 'hindi ito kumpletong talaan' : 'dili kini kompleto nga lista', $payload['answer']);
            $this->assertFalse($payload['meta']['rag']);
        }
    }

    public function test_translated_campus_facts_cover_profile_history_mission_vision_and_facility(): void
    {
        $cases = [
            ['What is the mission of NEMSU?', 'fil', 'Itinataguyod namin ang napapanatiling kaunlaran'],
            ['Unsa ang vision sa NEMSU?', 'auto', 'Usa ka unibersidad sa panukiduki'],
            ['When did NEMSU begin in Tandag?', 'fil', 'noong 1982'],
            ['Asa ang University Board Room sa Tandag?', 'auto', 'ikaduhang andana'],
            ["What is NEMSU's address?", 'fil', 'ang address ng unibersidad ay Rosario'],
            ['Asa dapit ang NEMSU Main Campus?', 'auto', 'Giila sa NEMSU ang Tandag isip Main Campus'],
        ];

        foreach ($cases as [$message, $language, $fact]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $rag = Mockery::mock(RagSearchService::class);
            $rag->shouldNotReceive('search');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm, $rag)
                ->chat($this->request($message, $language))
                ->getData(true);

            $this->assertStringContainsString($fact, $payload['answer'], $message);
            $this->assertStringContainsString('https://', $payload['answer']);
            $this->assertStringContainsString('nemsu.edu.ph/', $payload['answer']);
            $this->assertFalse($payload['meta']['rag']);
        }
    }

    public function test_multi_program_question_returns_localized_clarification_without_rag_or_llm(): void
    {
        foreach ([
            ['Is Biology or Computer Science offered at Tandag?', 'en', 'Which single program'],
            ['Compare BS Biology and BS Psychology sa Tandag.', 'fil', 'Aling iisang programa'],
            ['May BS Computer Science at BS Mathematics ba sa Tandag?', 'ceb', 'Hain nga usa ka programa'],
        ] as [$message, $language, $clarification]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $rag = Mockery::mock(RagSearchService::class);
            $rag->shouldNotReceive('search');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm, $rag)
                ->chat($this->request($message, $language))
                ->getData(true);

            $this->assertSame('campus_information', $payload['intent']);
            $this->assertStringContainsString($clarification, $payload['answer']);
            $this->assertFalse($payload['meta']['rag']);
        }
    }

    public function test_english_multi_program_clarification_uses_detected_language_over_saved_preference(): void
    {
        $user = new class {
            public string $preferred_language = 'ceb';

            public function update(array $attributes): void
            {
                $this->preferred_language = $attributes['preferred_language'];
            }
        };
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $rag = Mockery::mock(RagSearchService::class);
        $rag->shouldNotReceive('search');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm, $rag)
            ->chat($this->request('Is Biology or Computer Science offered at Tandag?', 'auto', $user))
            ->getData(true);

        $this->assertSame('en', $payload['meta']['language']);
        $this->assertStringContainsString('Which single program', $payload['answer']);
        $this->assertSame('en', $user->preferred_language);
        $this->assertFalse($payload['meta']['rag']);
    }

    public function test_combined_mission_and_vision_returns_both_verified_records_in_question_language(): void
    {
        $cases = [
            ["What is NEMSU's mission and vision?", 'auto', 'en', 'We drive sustainable development', 'A Research University advancing technology'],
            ['Ano ang misyon at bisyon ng NEMSU?', 'auto', 'fil', 'Itinataguyod namin ang napapanatiling kaunlaran', 'Isang unibersidad sa pananaliksik'],
            ['Unsa ang misyon ug bisyon sa NEMSU?', 'auto', 'ceb', 'Gipalambo namo ang malungtarong kalamboan', 'Usa ka unibersidad sa panukiduki'],
        ];

        foreach ($cases as [$message, $requestedLanguage, $expectedLanguage, $missionText, $visionText]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $rag = Mockery::mock(RagSearchService::class);
            $rag->shouldNotReceive('search');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm, $rag)
                ->chat($this->request($message, $requestedLanguage))
                ->getData(true);

            $this->assertSame($expectedLanguage, $payload['meta']['language']);
            $this->assertStringContainsString($missionText, $payload['answer']);
            $this->assertStringContainsString($visionText, $payload['answer']);
            $this->assertStringContainsString('https://sdg.nemsu.edu.ph/about', $payload['answer']);
            $this->assertFalse($payload['meta']['rag']);
        }
    }

    public function test_natural_board_room_location_question_returns_verified_facility_answer(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $rag = Mockery::mock(RagSearchService::class);
        $rag->shouldNotReceive('search');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm, $rag)
            ->chat($this->request('Where is the Board Room located?'))
            ->getData(true);

        $this->assertSame('campus_information', $payload['intent']);
        $this->assertStringContainsString('second floor of the Administration Building', $payload['answer']);
        $this->assertStringContainsString('nemsu.edu.ph/news/', $payload['answer']);
        $this->assertFalse($payload['meta']['rag']);
    }

    public function test_unmatched_and_complete_catalogue_campus_questions_are_cautious(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $rag = Mockery::mock(RagSearchService::class);
        $rag->shouldNotReceive('search');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');
        $controller = $this->controller($data, $llm, $rag);

        $unmatched = $controller->chat($this->request('What are the shuttle hours at NEMSU Tandag?'))->getData(true);
        $this->assertStringContainsString('cannot confirm', $unmatched['answer']);
        $this->assertFalse($unmatched['meta']['rag']);

        $unsupportedProgram = $controller->chat($this->request('Is College of Medicine offered at NEMSU Tandag?'))->getData(true);
        $this->assertStringContainsString('cannot confirm', $unsupportedProgram['answer']);
        $this->assertStringNotContainsString('College of Medicine is offered', $unsupportedProgram['answer']);
        $this->assertFalse($unsupportedProgram['meta']['rag']);

        $catalogue = $controller->chat($this->request('List all programs at Tandag.'))->getData(true);
        $this->assertStringContainsString('not a complete Tandag program catalogue', $catalogue['answer']);
        $this->assertStringNotContainsString('Bachelor of Arts in Economics', $catalogue['answer']);
        $this->assertFalse($catalogue['meta']['rag']);
    }

    public function test_store_directory_reads_store_names_without_fetching_menu_items(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('stores')->once()->andReturn([
            ['id' => 9, 'name' => 'Campus Cafe', 'slug' => 'campus-cafe', 'is_open' => true],
        ]);
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');
        $controller = $this->controller($data, $llm);

        $payload = $controller->chat($this->request('Please provide me the name of all the stores here in NEMSU.'))->getData(true);

        $this->assertSame('store_directory', $payload['intent']);
        $this->assertSame([], $payload['recommendations']);
        $this->assertSame('Campus Cafe', $payload['stores'][0]['name']);
        $this->assertStringContainsString('Campus Cafe', $payload['answer']);
        $this->assertStringContainsString('NEMSU stores:', $payload['answer']);
        $this->assertSame('Open', $this->lineStatus($payload['answer'], 'Campus Cafe'));
    }

    public function test_bisaya_store_directory_is_localized_without_calling_the_provider(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('stores')->once()->andReturn([
            ['id' => 9, 'name' => 'Campus Café', 'slug' => 'campus-cafe', 'is_open' => true],
            ['id' => 10, 'name' => 'Closed Stall', 'slug' => 'closed-stall', 'is_open' => false],
        ]);
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Unsa nga mga tindahan naa sa NEMSU?', 'auto'))
            ->getData(true);

        $this->assertSame('ceb', $payload['meta']['language']);
        $this->assertStringContainsString('Mga tindahan sa NEMSU:', $payload['answer']);
        $this->assertStringContainsString('Campus Café (Abli)', $payload['answer']);
        $this->assertStringContainsString('Closed Stall (Sirado)', $payload['answer']);
        $this->assertSame([], $payload['recommendations']);
    }

    public function test_filipino_store_directory_translates_labels_but_not_store_names(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('stores')->once()->andReturn([
            ['id' => 9, 'name' => 'NEMSU Café 27', 'slug' => 'cafe-27', 'is_open' => true],
            ['id' => 10, 'name' => 'Tita May Store', 'slug' => 'tita-may', 'is_open' => false],
        ]);
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Anong mga tindahan ang meron sa NEMSU?', 'auto'))
            ->getData(true);

        $this->assertSame('fil', $payload['meta']['language']);
        $this->assertStringContainsString('Mga tindahan sa NEMSU:', $payload['answer']);
        $this->assertStringContainsString('NEMSU Café 27 (Abierto)', $payload['answer']);
        $this->assertStringContainsString('Tita May Store (Sarado)', $payload['answer']);
    }

    public function test_bisaya_live_menu_fallback_localizes_text_and_preserves_product_name(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $item = $this->menuItem(3, 'Pancít Especial', 35, 2, 1);
        $data->shouldReceive('matchingAvailableItems')->once()->with('Unsa nga pagkaon ang available karon?')->andReturn(new Collection([$item]));
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Unsa nga pagkaon ang available karon?', 'auto'))
            ->getData(true);

        $this->assertSame('ceb', $payload['meta']['language']);
        $this->assertStringContainsString('Mga pagkaon nga available karon', $payload['answer']);
        $this->assertStringContainsString('35.00', $payload['answer']);
        $this->assertSame('Pancít Especial', $payload['recommendations'][0]['name']);
    }

    public function test_empty_bisaya_menu_results_are_localized(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('matchingAvailableItems')->once()->with('Unsa nga pagkaon ang available karon?')->andReturn(new Collection());
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Unsa nga pagkaon ang available karon?', 'auto'))
            ->getData(true);

        $this->assertSame('ceb', $payload['meta']['language']);
        $this->assertStringContainsString('Walay pagkaon nga available karon', $payload['answer']);
        $this->assertSame([], $payload['recommendations']);
    }

    public function test_bisaya_budget_response_localizes_totals_and_keeps_database_names(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('availableItems')->once()->with(50.0)
            ->andReturn(new Collection([$this->menuItem(4, 'Lumpia Special', 30, 3, 2)]));
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Pila akong mapalit sa 50 pesos?', 'auto'))
            ->getData(true);

        $this->assertSame('ceb', $payload['meta']['language']);
        $this->assertStringContainsString('Nabilin nga budget', $payload['answer']);
        $this->assertStringContainsString('Lumpia Special', $payload['answer']);
        $this->assertSame(1, $payload['recommendations'][0]['quantity']);
    }

    public function test_filipino_general_provider_offline_message_is_localized(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()->andThrow(new \RuntimeException('offline'));
        $llm->shouldReceive('provider')->once()->andReturn('ollama');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Ano ang photosynthesis?', 'auto'))
            ->getData(true);

        $this->assertSame('fil', $payload['meta']['language']);
        $this->assertStringContainsString('Hindi available ang AI provider ngayon', $payload['answer']);
    }

    public function test_bisaya_general_provider_offline_message_is_localized(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()->andThrow(new \RuntimeException('offline'));
        $llm->shouldReceive('provider')->once()->andReturn('ollama');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Unsa ang photosynthesis?', 'auto'))
            ->getData(true);

        $this->assertSame('ceb', $payload['meta']['language']);
        $this->assertStringContainsString('Dili available ang AI provider karon', $payload['answer']);
    }

    public function test_general_ai_prompt_requests_the_detected_language_and_preserves_code(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()
            ->withArgs(fn ($prompt) => str_contains($prompt, 'Filipino') && str_contains($prompt, 'preserving code syntax'))
            ->andReturn('Ang algorithm ay sunod-sunod na hakbang.');

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Ano ang algorithm?', 'auto'))
            ->getData(true);

        $this->assertSame('fil', $payload['meta']['language']);
        $this->assertSame('Ang algorithm ay sunod-sunod na hakbang.', $payload['answer']);
    }

    public function test_ambiguous_short_message_uses_saved_language_preference(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()
            ->withArgs(fn ($prompt) => str_contains($prompt, 'Cebuano/Bisaya'))
            ->andReturn('Sige.');
        $user = (object) ['preferred_language' => 'ceb'];

        $payload = $this->controller($data, $llm)
            ->chat($this->request('Okay', 'auto', $user))
            ->getData(true);

        $this->assertSame('ceb', $payload['meta']['language']);
        $this->assertSame('Sige.', $payload['answer']);
    }

    public function test_filipino_order_payment_and_delivery_guides_are_deterministic_and_localized(): void
    {
        $cases = [
            ['Paano umorder ng pagkain?', 'Buksan ang store page'],
            ['Paano magbayad?', 'Pansamantalang hindi available ang GCash'],
            ['May delivery ba?', 'delivery address at contact number'],
        ];

        foreach ($cases as [$message, $expected]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm)
                ->chat($this->request($message, 'auto'))
                ->getData(true);

            $this->assertSame('fil', $payload['meta']['language']);
            $this->assertStringContainsString($expected, $payload['answer']);
        }
    }

    public function test_nemsu_identity_returns_the_official_university_name_without_ai_provider(): void
    {
        foreach ([
            ['What does NEMSU stand for?', 'en'],
            ['Ano ang ibig sabihin ng NEMSU?', 'fil'],
            ['Unsa ang pasabot sa NEMSU?', 'ceb'],
        ] as [$message, $language]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');

            $rag = Mockery::mock(RagSearchService::class);
            $rag->shouldNotReceive('search');

            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm, $rag)
                ->chat($this->request($message, 'auto'))
                ->getData(true);

            $this->assertSame('campus_information', $payload['intent']);
            $this->assertSame($language, $payload['meta']['language']);
            $this->assertStringContainsString('North Eastern Mindanao State University', $payload['answer']);
            $this->assertFalse($payload['meta']['rag']);
        }
    }
    public function test_application_identity_and_features_do_not_depend_on_ai_provider(): void
    {
        foreach ([
            ['What is this application?', 'en', 'NEMChow AI is the assistant'],
            ['Unsa ni nga app?', 'ceb', 'Ang NEMChow AI mao ang assistant'],
            ['What can I do here?', 'en', 'As a customer, you can browse stores and menus'],
        ] as [$message, $language, $expected]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm)->chat($this->request($message, 'auto'))->getData(true);
            $this->assertSame($language, $payload['meta']['language']);
            $this->assertStringContainsString($expected, $payload['answer']);
        }
    }

    public function test_store_rating_answer_uses_only_verified_store_aggregates_without_provider(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('ratedStores')->once()->andReturn([
            ['name' => 'Actual Store A', 'average_rating' => 4.5, 'rating_count' => 8],
            ['name' => 'Actual Store B', 'average_rating' => 4.5, 'rating_count' => 2],
            ['name' => 'Unrated Store', 'average_rating' => null, 'rating_count' => 0],
        ]);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)->chat($this->request('Which store has the highest rating?'))->getData(true);

        $this->assertSame('store_ratings', $payload['intent']);
        $this->assertStringContainsString('Actual Store A', $payload['answer']);
        $this->assertStringContainsString('Actual Store B', $payload['answer']);
        $this->assertStringNotContainsString('Unrated Store', $payload['answer']);
        $this->assertStringContainsString('8 reviews', $payload['answer']);
    }

    public function test_vendor_and_admin_help_do_not_expose_privileged_guidance_to_customers(): void
    {
        foreach ([
            ['How can I manage my vendor inventory?', 'vendor_help', 'authorized vendor accounts'],
            ['What can an administrator manage?', 'administrator_help', 'authorized administrator accounts'],
        ] as [$message, $intent, $expected]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');
            $customer = (object) ['role' => 'customer', 'preferred_language' => 'en'];

            $payload = $this->controller($data, $llm)->chat($this->request($message, 'en', $customer))->getData(true);
            $this->assertSame($intent, $payload['intent']);
            $this->assertStringContainsString($expected, $payload['answer']);
            $this->assertSame(false, $payload['meta']['rag']);
        }
    }

    public function test_customer_feature_overview_lists_only_verified_customer_workflows(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');
        $customer = (object) ['role' => 'customer', 'preferred_language' => 'en'];

        $payload = $this->controller($data, $llm)->chat($this->request('What can I do in this app?', 'en', $customer))->getData(true);

        $this->assertSame('application_features', $payload['intent']);
        foreach (['browse stores and menus', 'prices and stock', 'cart', 'check out', 'order history and status', 'Profile'] as $feature) {
            $this->assertStringContainsString($feature, $payload['answer']);
        }
    }

    public function test_vendor_and_admin_receive_specific_verified_feature_guidance(): void
    {
        $cases = [
            ['How can I manage my vendor inventory?', 'vendor', 'low-stock summaries/history', 'export sales reports'],
            ['What can an administrator manage?', 'admin', 'low-stock alerts', 'verify payments'],
        ];
        foreach ($cases as [$message, $role, $first, $second]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');
            $user = (object) ['role' => $role, 'preferred_language' => 'en'];

            $payload = $this->controller($data, $llm)->chat($this->request($message, 'en', $user))->getData(true);
            $this->assertStringContainsString($first, $payload['answer']);
            $this->assertStringContainsString($second, $payload['answer']);
        }
    }

    public function test_greetings_are_deterministic_in_english_filipino_and_bisaya(): void
    {
        foreach ([
            ['hello', 'en', 'Hi! I\'m NEMChow AI'],
            ['Kumusta po!', 'fil', 'Kumusta! Ako ang NEMChow AI'],
            ['Maayong buntag', 'ceb', 'Maayong adlaw! Ako ang NEMChow AI'],
        ] as [$message, $language, $expected]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $data->shouldNotReceive('ratedStores');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm)->chat($this->request($message, 'auto'))->getData(true);
            $this->assertSame('greeting', $payload['intent']);
            $this->assertSame('text', $payload['response_type']);
            $this->assertSame([], $payload['recommendations']);
            $this->assertSame($language, $payload['meta']['language']);
            $this->assertStringContainsString($expected, $payload['answer']);
        }
    }

    public function test_payment_help_uses_live_gateway_gate_in_english_filipino_and_bisaya(): void
    {
        config()->set('services.paymongo.enabled', false);
        config()->set('services.paymongo.public_key', null);
        config()->set('services.paymongo.secret_key', null);
        config()->set('payments.types', [
            'cod' => ['key' => 'cod'], 'gcash' => ['key' => 'gcash'], 'paymaya' => ['key' => 'paymaya'],
        ]);

        foreach ([
            ['Can I pay using GCash?', 'en', 'GCash and Maya online payments are temporarily unavailable', 'Cash on Delivery is available'],
            ['Pwede ba GCash?', 'fil', 'Pansamantalang hindi available ang GCash at Maya', 'Cash on Delivery'],
            ['Ngano dili ko makabayad gamit ang GCash?', 'ceb', 'Sa pagkakaron, dili pa available ang GCash ug Maya', 'Cash on Delivery'],
        ] as [$message, $language, $gatewayText, $codText]) {
            $data = Mockery::mock(ChatDataRepository::class);
            $data->shouldNotReceive('stores');
            $data->shouldNotReceive('availableItems');
            $llm = Mockery::mock(LlmService::class);
            $llm->shouldNotReceive('ask');
            $llm->shouldNotReceive('generateGeneral');

            $payload = $this->controller($data, $llm)->chat($this->request($message, 'auto'))->getData(true);
            $this->assertSame('payment_help', $payload['intent']);
            $this->assertSame($language, $payload['meta']['language']);
            $this->assertStringContainsString($gatewayText, $payload['answer']);
            $this->assertStringContainsString($codText, $payload['answer']);
        }
    }

    public function test_payment_help_does_not_claim_cash_on_delivery_when_not_configured(): void
    {
        config()->set('services.paymongo.enabled', false);
        config()->set('services.paymongo.public_key', null);
        config()->set('services.paymongo.secret_key', null);
        config()->set('payments.types', ['gcash' => ['key' => 'gcash'], 'paymaya' => ['key' => 'paymaya']]);
        $data = Mockery::mock(ChatDataRepository::class);
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $llm->shouldNotReceive('generateGeneral');

        $payload = $this->controller($data, $llm)->chat($this->request('What payment methods are available?'))->getData(true);

        $this->assertStringContainsString('No other payment method is currently available', $payload['answer']);
        $this->assertStringNotContainsString('Cash on Delivery is available', $payload['answer']);
    }

    public function test_direct_customer_order_submission_rejects_disabled_wallet_before_database_work(): void
    {
        config()->set('services.paymongo.enabled', false);
        config()->set('payments.types', [
            'cod' => ['key' => 'cod', 'requires_account_number' => false],
            'gcash' => ['key' => 'gcash', 'requires_account_number' => true],
            'paymaya' => ['key' => 'paymaya', 'requires_account_number' => true],
        ]);
        $controller = new \App\Http\Controllers\OrderController(
            Mockery::mock(PaymongoService::class), new PaymentAvailability()
        );
        $request = Request::create('/orders', 'POST', ['payment_method' => 'gcash']);

        try {
            $controller->store($request);
            $this->fail('Expected disabled wallet checkout to be rejected before database work.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertStringContainsString('temporarily unavailable', $exception->errors()['payment_method'][0]);
        }
    }

    public function test_menu_answer_and_cards_use_the_same_valid_recommendation_records(): void
    {
        config()->set('services.ai.max_recommendations', 4);
        $items = collect([
            $this->menuItem(1, 'Isaw', 20, 2, 1),
            $this->menuItem(2, 'Fish Ball', 25, 2, 1),
            $this->menuItem(3, 'Lumpia', 30, 2, 1),
            $this->menuItem(4, 'Kikiam', 35, 2, 1),
            $this->menuItem(5, 'Unlisted Sisig', 40, 2, 1),
        ]);
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldReceive('matchingAvailableItems')->once()->with('Recommend food')->andReturn($items);
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');

        $payload = $this->controller($data, $llm)->chat($this->request('Recommend food'))->getData(true);
        $cardNames = array_column($payload['recommendations'], 'name');
        $this->assertSame(['Isaw', 'Fish Ball', 'Lumpia', 'Kikiam'], $cardNames);
        foreach ($cardNames as $name) $this->assertStringContainsString($name, $payload['answer']);
        $this->assertStringNotContainsString('Unlisted Sisig', $payload['answer']);
        foreach ($payload['recommendations'] as $card) {
            $this->assertIsNumeric($card['price']);
            $this->assertGreaterThanOrEqual(0, $card['price']);
            $this->assertSame('Actual Store', $card['store_name']);
            $this->assertSame('actual-store', $card['store_slug']);
        }
    }

    public function test_menu_question_fetches_menu_results_and_returns_menu_response_type(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $menuItem = new MenuItem(['name' => 'Pancit', 'price' => 35, 'image' => null]);
        $menuItem->id = 3;
        $menuItem->setRelation('store', (object) ['name' => 'Campus Cafe', 'slug' => 'campus-cafe']);
        $data->shouldReceive('matchingAvailableItems')->once()->with('What food is available?')->andReturn(new Collection([$menuItem]));
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldNotReceive('ask');
        $payload = $this->controller($data, $llm)->chat($this->request('What food is available?'))->getData(true);

        $this->assertSame('live_menu', $payload['intent']);
        $this->assertSame('live_menu', $payload['response_type']);
        $this->assertSame('Pancit', $payload['recommendations'][0]['name']);
        $this->assertStringContainsString('Pancit', $payload['answer']);
    }

    public function test_general_question_uses_provider_and_has_honest_offline_fallback(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()->andThrow(new \RuntimeException('offline'));
        $llm->shouldReceive('provider')->once()->andReturn('ollama');
        $payload = $this->controller($data, $llm)->chat($this->request('What is an algorithm?'))->getData(true);

        $this->assertSame('programming_help', $payload['intent']);
        $this->assertSame('An algorithm is a precise sequence of steps for solving a problem or completing a task.', $payload['answer']);
        $this->assertFalse($payload['meta']['llm']);
        $this->assertSame([], $payload['recommendations']);
    }

    public function test_technical_question_about_food_ordering_and_payment_uses_ai_generation(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $data->shouldNotReceive('stores');
        $data->shouldNotReceive('availableItems');

        $expectedAnswer = 'An API connects the frontend, backend, and database to process a food order.';

        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')
            ->once()
            ->with(Mockery::type('string'))
            ->andReturn($expectedAnswer);

        $question = 'Explain how an API connects the frontend, backend, and database in a food ordering app, including how customers place an order and make a payment.';

        $payload = $this->controller($data, $llm)
            ->chat($this->request($question))
            ->getData(true);

        $this->assertSame('programming_help', $payload['intent']);
        $this->assertSame($expectedAnswer, $payload['answer']);
        $this->assertSame([], $payload['recommendations']);
    }

    public function test_general_question_passes_recent_conversation_for_follow_up_context(): void
    {
        $data = Mockery::mock(ChatDataRepository::class);
        $llm = Mockery::mock(LlmService::class);
        $llm->shouldReceive('generateGeneral')->once()
            ->withArgs(fn (string $prompt) => str_contains($prompt, 'USER: What is photosynthesis?')
                && str_contains($prompt, 'ASSISTANT: It is how plants make food using light.')
                && str_contains($prompt, 'Current question: Can you explain that more simply?'))
            ->andReturn('Plants use light to make their own food.');

        $request = $this->request('Can you explain that more simply?');
        $request->merge(['history' => [
            ['role' => 'user', 'content' => 'What is photosynthesis?'],
            ['role' => 'assistant', 'content' => 'It is how plants make food using light.'],
        ]]);
        $payload = $this->controller($data, $llm)->chat($request)->getData(true);

        $this->assertSame('Plants use light to make their own food.', $payload['answer']);
    }
    private function controller(ChatDataRepository $data, LlmService $llm, ?RagSearchService $rag = null): AiChatController
    {
        return new AiChatController(
            $rag ?? Mockery::mock(RagSearchService::class), $llm,
            new ChatIntentClassifier(), new BudgetRecommendationService(),
            new PrivateOrderLookup(), $data, new ChatLanguageDetector(), new StaticKnowledgeService(), new PaymentAvailability(), new CampusKnowledgeService(),
        );
    }

    private function request(string $message, string $language = 'en', $user = null): Request
    {
        $request = Request::create('/ai/chat', 'POST', ['message' => $message, 'language' => $language]);
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    private function menuItem(int $id, string $name, float $price, int $stock, int $storeId): MenuItem
    {
        $item = new MenuItem([
            'store_id' => $storeId, 'name' => $name, 'price' => $price,
            'current_stock' => $stock, 'is_available' => true, 'status' => 'fresh',
        ]);
        $item->id = $id;
        $item->setRelation('store', (object) [
            'id' => $storeId, 'name' => 'Actual Store', 'slug' => 'actual-store', 'is_open' => true,
        ]);
        return $item;
    }

    private function lineStatus(string $answer, string $storeName): string
    {
        preg_match('/'.preg_quote($storeName, '/').' \(([^)]+)\)/u', $answer, $matches);
        return $matches[1] ?? '';
    }
}
