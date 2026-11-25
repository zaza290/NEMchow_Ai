<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    /**
     * Get the user's cart items.
     */
    public function index()
    {
        $cartItems = CartItem::with(['menuItem.store'])
            ->where('user_id', Auth::id())
            ->get();

        return response()->json($cartItems);
    }

    /**
     * Add or update an item in the cart.
     */
    public function store(Request $request)
    {
        $request->validate([
            'menu_item_id' => 'required|exists:menu_items,id',
            'quantity' => 'required|integer|min:0',
        ]);

        $menuItem = MenuItem::findOrFail($request->menu_item_id);

        if ($request->quantity <= 0) {
            CartItem::where('user_id', Auth::id())
                ->where('menu_item_id', $request->menu_item_id)
                ->delete();
            return response()->json(['success' => true, 'removed' => true]);
        }

        if ($menuItem->current_stock < $request->quantity) {
            return response()->json(['error' => 'Insufficient stock'], 422);
        }

        $cartItem = CartItem::updateOrCreate(
            ['user_id' => Auth::id(), 'menu_item_id' => $request->menu_item_id],
            ['quantity' => $request->quantity]
        );

        return response()->json([
            'success' => true,
            'cart_item' => $cartItem->load('menuItem.store')
        ]);
    }

    /**
     * Update the quantity of a specific cart item.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $cartItem = CartItem::where('user_id', Auth::id())->where('id', $id)->firstOrFail();
        $menuItem = $cartItem->menuItem;

        if ($request->quantity <= 0) {
            $cartItem->delete();
            return response()->json(['success' => true, 'removed' => true]);
        }

        if ($menuItem->current_stock < $request->quantity) {
            return response()->json(['error' => 'Insufficient stock'], 422);
        }

        $cartItem->update(['quantity' => $request->quantity]);

        return response()->json([
            'success' => true,
            'cart_item' => $cartItem->load('menuItem.store')
        ]);
    }

    /**
     * Remove an item from the cart.
     */
    public function destroy($id)
    {
        $cartItem = CartItem::where('user_id', Auth::id())->where('id', $id)->firstOrFail();
        $cartItem->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Clear the entire cart.
     */
    public function clear()
    {
        CartItem::where('user_id', Auth::id())->delete();
        return response()->json(['success' => true]);
    }
}
