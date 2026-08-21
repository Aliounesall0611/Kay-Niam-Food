<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->with('category')
            ->where('is_available', true)
            ->whereHas('category', fn ($category) => $category->where('is_active', true))
            ->when($request->string('category')->isNotEmpty(), function ($query) use ($request): void {
                $query->whereHas('category', fn ($category) => $category
                    ->where('slug', $request->string('category')->toString())
                    ->where('is_active', true));
            })
            ->orderByDesc('is_featured')
            ->orderBy('display_order')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', compact('categories', 'products'));
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_available && $product->category->is_active, 404);

        return view('catalog.show', compact('product'));
    }
}
