<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use App\Services\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cart, PromotionService $promotions): View
    {
        $cartItems = $cart->details();
        $subtotal = (int) $cartItems->sum('total_xof');
        $promotionQuote = null;
        try {
            $promotionQuote = $promotions->quote($subtotal, session('promotion_code'));
        } catch (ValidationException) {
            session()->forget('promotion_code');
        }

        return view('cart.index', ['cartItems' => $cartItems, 'subtotal' => $subtotal, 'promotionQuote' => $promotionQuote, 'total' => $promotionQuote['total_xof'] ?? $subtotal]);
    }

    public function store(Request $request, Product $product, CartService $cart): RedirectResponse
    {
        abort_unless($product->is_available && $product->category()->where('is_active', true)->exists(), 404);
        $validated = $request->validate(['quantity' => ['required', 'integer', 'between:1,20'], 'instructions' => ['nullable', 'string', 'max:500']]);
        $cart->add($product, $validated['quantity'], $validated['instructions'] ?? null);

        return redirect()->route('cart.index')->with('success', 'Le produit a été ajouté au panier.');
    }

    public function update(Request $request, Product $product, CartService $cart): RedirectResponse
    {
        abort_unless($cart->contains($product), 404);
        $validated = $request->validate(['quantity' => ['required', 'integer', 'between:1,20'], 'instructions' => ['nullable', 'string', 'max:500']]);
        $cart->update($product, $validated['quantity'], $validated['instructions'] ?? null);

        return back()->with('success', 'Le panier a été mis à jour.');
    }

    public function destroy(Product $product, CartService $cart): RedirectResponse
    {
        $cart->remove($product);

        return back()->with('success', 'Le produit a été retiré du panier.');
    }

    public function clear(CartService $cart): RedirectResponse
    {
        $cart->clear();
        session()->forget('promotion_code');

        return back()->with('success', 'Le panier a été vidé.');
    }
}
