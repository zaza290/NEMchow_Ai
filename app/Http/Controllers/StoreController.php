<?php
namespace App\Http\Controllers;

use App\Models\Store;
use Inertia\Inertia;

class StoreController extends Controller
{
    public function index()
    {
        try {
            $stores = Store::with(['menuItems' => function($q) {
                    $q->select('id', 'store_id', 'name')
                      ->where('is_available', true)
                      ->where('current_stock', '>', 0);
                }])
                ->withCount('orders')
                ->withAvg('ratings', 'rating')
                ->orderByDesc('is_open')
                ->orderBy('name')
                ->get();

            return Inertia::render('Stores/Index', [
                'stores' => $stores,
            ]);
        } catch (\Exception $e) {
            \Log::error('Store index error: ' . $e->getMessage());
            return Inertia::render('Stores/Index', [
                'stores' => [],
                'error' => 'Failed to load stores. Please try again later.'
            ]);
        }
    }

    public function show($slug)
    {
        try {
            $store = Store::where('slug', $slug)
                ->with(['menuItems' => function($q) {
                    $q->where('is_available', true);
                }])
                ->with(['ratings.user'])
                ->firstOrFail();

            return Inertia::render('Stores/Show', [
                'store' => $store,
                'averageRating' => (float) ($store->ratings()->avg('rating') ?? 0),
                'totalRatings' => (int) $store->ratings()->count(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Store show error (' . $slug . '): ' . $e->getMessage());
            abort(404);
        }
    }
}
