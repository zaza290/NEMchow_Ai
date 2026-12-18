<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Rating;
use App\Models\Store;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'type' => (string) $request->query('type', ''),
            'rating' => (string) $request->query('rating', ''),
            'store_id' => (string) $request->query('store_id', ''),
            'menu_item_id' => (string) $request->query('menu_item_id', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'sort' => (string) $request->query('sort', 'newest'),
        ];

        $query = Rating::query()
            ->with([
                'user:id,name',
                'store:id,name',
                'menuItem:id,name,store_id',
            ]);

        if ($filters['type'] === 'store') {
            $query->whereNull('menu_item_id');
        } elseif ($filters['type'] === 'food') {
            $query->whereNotNull('menu_item_id');
        }

        if (in_array($filters['rating'], ['1', '2', '3', '4', '5'], true)) {
            $query->where('rating', (int) $filters['rating']);
        }

        if ($filters['store_id'] !== '' && ctype_digit($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if ($filters['menu_item_id'] !== '' && ctype_digit($filters['menu_item_id'])) {
            $query->where('menu_item_id', (int) $filters['menu_item_id']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('comment', 'ilike', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'ilike', "%{$search}%");
                    })
                    ->orWhereHas('store', function ($storeQuery) use ($search) {
                        $storeQuery->where('name', 'ilike', "%{$search}%");
                    })
                    ->orWhereHas('menuItem', function ($menuQuery) use ($search) {
                        $menuQuery->where('name', 'ilike', "%{$search}%");
                    });
            });
        }

        if ($filters['sort'] === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($filters['sort'] === 'highest') {
            $query->orderBy('rating', 'desc')->orderBy('created_at', 'desc');
        } elseif ($filters['sort'] === 'lowest') {
            $query->orderBy('rating', 'asc')->orderBy('created_at', 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $ratings = $query->paginate(15)->withQueryString();

        $summary = [
            'total' => Rating::count(),
            'average' => round((float) (Rating::avg('rating') ?? 0), 2),
            'store_total' => Rating::whereNull('menu_item_id')->count(),
            'food_total' => Rating::whereNotNull('menu_item_id')->count(),
        ];

        return Inertia::render('Admin/Feedback/Index', [
            'ratings' => $ratings,
            'summary' => $summary,
            'stores' => Store::select('id', 'name')->orderBy('name')->get(),
            'menuItems' => MenuItem::select('id', 'name', 'store_id')
                ->orderBy('name')
                ->get(),
            'filters' => $filters,
        ]);
    }
}