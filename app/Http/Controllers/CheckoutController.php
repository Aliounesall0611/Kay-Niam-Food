<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Services\CartService;
use App\Services\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(CartService $cart, PromotionService $promotions): View|RedirectResponse
    {
        $cartItems = $cart->details();
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Votre panier est vide.']);
        }

        $checkoutToken = (string) Str::uuid();
        session(['checkout_token' => $checkoutToken]);
        $subtotal = (int) $cartItems->sum('total_xof');
        $promotionQuote = $promotions->quote($subtotal, session('promotion_code'));

        return view('checkout.create', ['cartItems' => $cartItems, 'subtotal' => $subtotal, 'promotionQuote' => $promotionQuote, 'total' => $promotionQuote['total_xof'] ?? $subtotal, 'checkoutToken' => $checkoutToken]);
    }

    public function store(Request $request, CartService $cart, PromotionService $promotions): RedirectResponse
    {
        $validated = $request->validate([
            'checkout_token' => ['required', 'uuid'],
            'order_type' => ['required', Rule::in([OrderType::Pickup->value])],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! hash_equals((string) session('checkout_token'), $validated['checkout_token'])) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Cette confirmation a expiré. Veuillez recommencer.']);
        }

        $lines = $cart->details();
        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Votre panier est vide.']);
        }

        $promotionCode = session('promotion_code');
        $order = DB::transaction(function () use ($request, $validated, $lines, $promotionCode, $promotions): Order {
            $existing = Order::where('checkout_token', $validated['checkout_token'])->first();
            if ($existing) {
                return $existing;
            }

            $productIds = $lines->pluck('product.id');
            $products = Product::query()->with('category')->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0;
            foreach ($lines as $line) {
                $product = $products->get($line['product']->id);
                abort_unless($product && $product->is_available && $product->category?->is_active, 422, 'Un produit du panier n’est plus disponible.');
                $subtotal += $product->price_xof * $line['quantity'];
            }
            $promotionQuote = $promotions->quote($subtotal, $promotionCode, true);
            $discount = (int) ($promotionQuote['discount_xof'] ?? 0);

            $order = Order::create([
                'checkout_token' => $validated['checkout_token'], 'reference' => $this->newReference(),
                'customer_id' => $request->user()->id, 'customer_name' => $request->user()->name,
                'customer_phone' => $request->user()->phone, 'order_type' => OrderType::Pickup,
                'status' => OrderStatus::PendingValidation, 'payment_status' => PaymentStatus::Unpaid,
                'subtotal_xof' => $subtotal, 'delivery_fee_xof' => 0, 'discount_xof' => $discount,
                'total_xof' => $subtotal - $discount, 'customer_notes' => $validated['customer_notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $product = $products->get($line['product']->id);
                $order->items()->create([
                    'product_id' => $product->id, 'product_name' => $product->name,
                    'unit_price_xof' => $product->price_xof, 'quantity' => $line['quantity'],
                    'total_xof' => $product->price_xof * $line['quantity'], 'instructions' => $line['instructions'],
                ]);
            }
            if ($promotionQuote) {
                $promotions->redeem($promotionQuote, $order, $request->user());
            }

            $order->statusHistory()->create(['changed_by' => $request->user()->id, 'new_status' => OrderStatus::PendingValidation, 'reason' => 'Commande confirmée par le client.']);

            $staff = User::query()
                ->where('is_active', true)
                ->whereIn('role', [UserRole::Secretary->value, UserRole::Admin->value])
                ->get();
            Notification::send($staff, new NewOrderNotification($order));

            return $order;
        });

        $cart->clear();
        session()->forget(['checkout_token', 'promotion_code']);

        return redirect()->route('client.orders.show', $order)->with('success', 'Commande transmise. Le fast-food vous appellera pour la valider.');
    }

    private function newReference(): string
    {
        do {
            $reference = 'KNF-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Order::where('reference', $reference)->exists());

        return $reference;
    }
}
