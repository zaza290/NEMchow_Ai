<?php

namespace Tests\Feature;

use App\Services\LlmService;
use App\Services\RagSearchService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AiChatLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_auto_detects_language_and_saves_preference(): void
    {
        $user = User::factory()->create(['preferred_language' => null]);

        $this->actingAs($user)
            ->postJson(route('ai.chat'), [
                'message' => 'Unsa ang available nga pagkaon karon?',
                'language' => 'auto',
            ])
            ->assertOk()
            ->assertJsonPath('meta.language', 'ceb');

        $this->assertSame('ceb', $user->fresh()->preferred_language);
    }

    public function test_chat_uses_explicit_language_and_accepts_non_ascii_text(): void
    {
        $user = User::factory()->create(['preferred_language' => null]);

        $this->actingAs($user)
            ->postJson(route('ai.chat'), [
                'message' => '¿Qué comida está disponible?',
                'language' => 'es',
            ])
            ->assertOk()
            ->assertJsonPath('meta.language', 'es');

        $this->assertSame('es', $user->fresh()->preferred_language);
    }

    public function test_live_menu_question_skips_the_remote_knowledge_lookup(): void
    {
        $this->mock(RagSearchService::class)
            ->shouldNotReceive('search');

        $this->mock(LlmService::class)
            ->shouldReceive('ask')
            ->once()
            ->andReturn('Here are the available items.');

        $this->actingAs(User::factory()->create())
            ->postJson(route('ai.chat'), [
                'message' => 'What food is available right now?',
                'language' => 'en',
            ])
            ->assertOk()
            ->assertJsonPath('answer', 'Here are the available items.')
            ->assertJsonPath('meta.rag', false);
    }

    public function test_app_knowledge_dataset_import_is_repeatable_and_searchable(): void
    {
        $this->artisan('rag:import')->assertExitCode(0);
        $documentCount = DB::table('rag_documents')->count();

        $this->artisan('rag:import')->assertExitCode(0);

        $this->assertSame($documentCount, DB::table('rag_documents')->count());

        $results = app(RagSearchService::class)->search('Can I pay with GCash or Maya?');

        $this->assertContains('payment-methods', array_column($results, 'document_id'));
    }
}
