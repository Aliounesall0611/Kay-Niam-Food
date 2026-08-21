<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartService
{
    private const SESSION_KEY = 'cart';

    private const MAX_LINES = 25;

    public function add(Product $product, int $quantity, ?string $instructions = null): void
    {
        $cart = session(self::SESSION_KEY, []);
        $existing = $cart[$product->id] ?? null;

        if ($existing === null && count($cart) >= self::MAX_LINES) {
            throw ValidationException::withMessages(['cart' => 'Le panier ne peut pas contenir plus de 25 produits différents.']);
        }

        $cart[$product->id] = [
            'quantity' => min(20, ($existing['quantity'] ?? 0) + $quantity),
            'instructions' => $instructions ?: ($existing['instructions'] ?? null),
        ];

        session([self::SESSION_KEY => $cart]);
    }

    public function update(Product $product, int $quantity, ?string $instructions = null): void
    {
        $cart = session(self::SESSION_KEY, []);
        $cart[$product->id] = ['quantity' => $quantity, 'instructions' => $instructions];
        session([self::SESSION_KEY => $cart]);
    }

    public function contains(Product $product): bool
    {
        return array_key_exists((string) $product->id, session(self::SESSION_KEY, []));
    }

    public function remove(Product $product): void
    {
        $cart = session(self::SESSION_KEY, []);
        unset($cart[$product->id]);
        session([self::SESSION_KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function details(): Collection
    {
        $cart = array_slice(session(self::SESSION_KEY, []), 0, self::MAX_LINES, true);
        $products = Product::query()
            ->with('category')
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        return collect($cart)->map(function (array $line, string $productId) use ($products): ?array {
            $product = $products->get($productId);

            if (! $product || ! $product->is_available || ! $product->category?->is_active) {
                return null;
            }

            $quantity = max(1, min(20, (int) ($line['quantity'] ?? 1)));

            return [
                'product' => $product,
                'quantity' => $quantity,
                'instructions' => $line['instructions'] ?? null,
                'total_xof' => $product->price_xof * $quantity,
            ];
        })->filter()->values();
    }

    public function count(): int
    {
        return $this->details()->sum('quantity');
    }
}
