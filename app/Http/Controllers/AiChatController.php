<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Store;
use App\Services\LlmService;
use App\Services\RagSearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiChatController extends Controller
{
    public function __construct(
        private RagSearchService $rag,
        private LlmService $llm,
    ) {
    }

    /**
     * Handle a single chat message from the NEMChow AI assistant.
     */
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:500'],
            'language' => ['nullable', 'string', 'in:auto,en,fil,ceb,es'],
        ]);

        $message = trim($validated['message']);
        $user = $request->user();
        $language = $this->resolveLanguage($message, $validated['language'] ?? 'auto', $user);
        if ($user && $language !== 'auto') {
            $user->update(['preferred_language' => $language]);
        }

        $budget = $this->detectBudget($message);
        $wantsOrderStatus = $this->wantsOrderStatus($message);

        // 1. Live database data (prices, availability, stores, orders)
        $items = $this->availableItems($budget);
        $stores = $this->openStores();
        $orders = $wantsOrderStatus ? $this->recentOrders($user) : [];

        $liveData = $this->formatLiveData($items, $stores, $orders, $budget);

        // Live menu and order questions do not need a remote embedding lookup.
        $knowledge = $this->needsKnowledgeSearch($message, $wantsOrderStatus)
            ? $this->rag->search($message, (int) config('services.ai.max_knowledge', 4))
            : [];

        $knowledgeText = '';
        foreach ($knowledge as $doc) {
            $knowledgeText .= '- ' . ($doc['question'] ?? '') . ': ' . ($doc['content'] ?? '') . "\n";
        }

        // 3. Generate the answer with the configured LLM provider
        $llmAvailable = true;
        $answer = '';

        try {
            $answer = $this->llm->ask(
                $message,
                $knowledgeText,
                $liveData . "\nRESPONSE LANGUAGE: " . $this->languageName($language)
            );
        } catch (Throwable $e) {
            $llmAvailable = false;
            Log::warning('NEMChow AI: LLM request failed.', [
                'provider' => $this->llm->provider(),
                'error' => $e->getMessage(),
            ]);
        }

        $recommendations = $this->recommendations($items);

        if (!$llmAvailable || $answer === '') {
            $answer = $this->fallbackAnswer($recommendations, $budget, $wantsOrderStatus, $orders, $language);
        }

        return response()->json([
            'answer' => $answer,
            'recommendations' => $recommendations,
            'meta' => [
                'llm' => $llmAvailable,
                'rag' => count($knowledge) > 0,
                'budget' => $budget,
                'language' => $language,
            ],
        ]);
    }

    /**
     * Available (purchasable) menu items, optionally limited to a budget.
     */
    private function availableItems(?float $budget)
    {
        return MenuItem::query()
            ->purchasable()
            ->with('store:id,name,slug,is_open')
            ->when($budget !== null, fn ($query) => $query->where('price', '<=', $budget))
            ->orderBy('price')
            ->limit(15)
            ->get();
    }

    /**
     * Currently open stores.
     */
    private function openStores()
    {
        return Store::query()
            ->where('is_open', true)
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'slug']);
    }

    /**
     * The signed-in user's most recent orders.
     */
    private function recentOrders($user)
    {
        return $user->orders()
            ->with('store:id,name')
            ->latest()
            ->limit(3)
            ->get(['id', 'order_number', 'status', 'total_amount', 'store_id', 'created_at']);
    }

    /**
     * Build the grounded recommendation payload returned to the frontend.
     */
    private function recommendations($items): array
    {
        return $items
            ->take((int) config('services.ai.max_recommendations', 4))
            ->map(fn (MenuItem $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'price' => (float) $item->price,
                'image' => $item->image,
                'store_name' => $item->store?->name,
                'store_slug' => $item->store?->slug,
            ])
            ->values()
            ->all();
    }

    /**
     * Human-readable live data block passed to the model as grounding context.
     */
    private function formatLiveData($items, $stores, array $orders, ?float $budget): string
    {
        $lines = [];

        if ($budget !== null) {
            $lines[] = 'The student mentioned a budget of ₱' . number_format($budget, 2) . '.';
        }

        $lines[] = 'AVAILABLE FOOD ITEMS:';
        if ($items->isEmpty()) {
            $lines[] = '- No available items match the request right now.';
        } else {
            foreach ($items as $item) {
                $lines[] = '- ' . $item->name . ' — ₱' . number_format((float) $item->price, 2)
                    . ' at ' . ($item->store?->name ?? 'Unknown store')
                    . ' (in stock: ' . $item->current_stock . ')';
            }
        }

        $lines[] = '';
        $lines[] = 'OPEN STORES:';
        if ($stores->isEmpty()) {
            $lines[] = '- No stores are currently open.';
        } else {
            foreach ($stores as $store) {
                $lines[] = '- ' . $store->name;
            }
        }

        if (!empty($orders)) {
            $lines[] = '';
            $lines[] = 'THIS STUDENT\'S RECENT ORDERS:';
            foreach ($orders as $order) {
                $lines[] = '- ' . $order->order_number . ' from ' . ($order->store?->name ?? 'a store')
                    . ': status "' . $order->status . '", total ₱' . number_format((float) $order->total_amount, 2)
                    . ' (placed ' . $order->created_at?->diffForHumans() . ')';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Detect a peso budget mentioned in natural language.
     */
    private function detectBudget(string $message): ?float
    {
        $patterns = [
            '/(?:₱|php|peso|pesos)\s*([0-9]+(?:\.[0-9]+)?)/i',
            '/(?:under|below|less than|less|within|max|maximum|budget of|budget|around|about|only)\s*(?:₱|php|peso|pesos)?\s*([0-9]+(?:\.[0-9]+)?)/i',
            '/([0-9]+(?:\.[0-9]+)?)\s*(?:pesos|peso|php|₱)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $matches)) {
                $value = (float) $matches[1];

                if ($value > 0 && $value <= 100000) {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Determine whether the student is asking about their own order status.
     */
    private function wantsOrderStatus(string $message): bool
    {
        return (bool) preg_match(
            '/(order status|my order|track|tracking|order number|asa na|kumusta ang order|status sa order)/i',
            $message
        );
    }

    private function needsKnowledgeSearch(string $message, bool $wantsOrderStatus): bool
    {
        if ($wantsOrderStatus) {
            return false;
        }

        return !preg_match(
            '/\b(available|food|menu|price|cost|cheap|affordable|snack|dish|store|buy|recommend|suggest|eat)\b/i',
            $message
        );
    }

    private function resolveLanguage(string $message, string $requested, $user): string
    {
        if ($requested !== 'auto') {
            return $requested;
        }

        $saved = trim((string) ($user?->preferred_language ?: ''));
        if ($saved !== '' && $saved !== 'auto') {
            return $saved;
        }

        if (preg_match('/(?:\b(kumusta|salamat|maa|unsa|palihog|asa|sige|daghan|lami)\b|[ñáéíóú])/iu', $message)) {
            return 'ceb';
        }
        if (preg_match('/(?:\b(kumusta|salamat|po|ako|ang|mga|magkano|saan|pwede)\b)/iu', $message)) {
            return 'fil';
        }
        if (preg_match('/(?:\b(hola|por favor|gracias|cuánto|comida)\b|[¿¡])/iu', $message)) {
            return 'es';
        }

        return 'en';
    }

    private function languageName(string $language): string
    {
        return match ($language) {
            'ceb' => 'Cebuano/Bisaya',
            'fil' => 'Filipino',
            'es' => 'Spanish',
            default => 'English',
        };
    }

    /**
     * Deterministic, data-grounded reply used when the LLM is unavailable.
     */
    private function fallbackAnswer(array $recommendations, ?float $budget, bool $wantsOrderStatus, array $orders, string $language): string
    {
        $parts = [];
        $latestLabel = match ($language) {
            'ceb' => 'Aniay imong pinakabag-ong order:',
            'fil' => 'Narito ang pinakabagong order mo:',
            'es' => 'Aquí está tu pedido más reciente:',
            default => 'Here is your latest order:',
        };
        $availableLabel = match ($language) {
            'ceb' => 'Ania ang magamit nga mga pagkaon karon:',
            'fil' => 'Narito ang mga pagkaing available ngayon:',
            'es' => 'Estos son los productos disponibles ahora:',
            default => 'Available items right now:',
        };
        $noInfo = match ($language) {
            'ceb' => 'Pasensya, wala pa koy mahatag nga impormasyon bahin niini.',
            'fil' => 'Pasensya, wala pa akong impormasyong iyan. Maaari mong tingnan ang Stores page.',
            'es' => 'Lo siento, aún no tengo esa información.',
            default => "Sorry, I don't have that information yet.",
        };

        if ($wantsOrderStatus && !empty($orders)) {
            $parts[] = $latestLabel;
            foreach ($orders as $order) {
                $parts[] = '- ' . $order->order_number . ' from ' . ($order->store?->name ?? 'a store')
                    . ' — ' . strtoupper($order->status);
            }
        }

        if (!empty($recommendations)) {
            $label = $budget !== null
                ? $availableLabel . ' ₱' . number_format($budget, 2)
                : $availableLabel;
            $parts[] = $label;
            foreach ($recommendations as $item) {
                $parts[] = '- ' . $item['name'] . ' — ₱' . number_format($item['price'], 2)
                    . ' at ' . ($item['store_name'] ?? 'a store');
            }
        }

        if (empty($parts)) {
            return $noInfo . ' ' . ($language === 'en'
                ? 'You can browse the Stores page or ask me about available food and prices.'
                : '');
        }

        $parts[] = '';
        $parts[] = '(Answered from live menu data — the AI model is offline right now.)';

        return implode("\n", $parts);
    }
}
