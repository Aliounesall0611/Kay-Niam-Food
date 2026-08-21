<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartPromotionController extends Controller
{
    public function store(Request $request, CartService $cart, PromotionService $promotions): RedirectResponse
    {
        $v = $request->validate(['promotion_code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9-]+$/']]);
        $subtotal = (int) $cart->details()->sum('total_xof');
        if ($subtotal <= 0) {
            return back()->withErrors(['promotion_code' => 'Votre panier est vide.']);
        } $quote = $promotions->quote($subtotal, $v['promotion_code']);
        session(['promotion_code' => $quote['code']]);

        return back()->with('success', 'Code promotionnel appliqué.');
    }

    public function destroy(): RedirectResponse
    {
        session()->forget('promotion_code');

        return back()->with('success', 'Code promotionnel retiré.');
    }
}
