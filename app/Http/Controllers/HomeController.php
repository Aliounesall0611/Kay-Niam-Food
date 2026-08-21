<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->whereHas('products', fn ($query) => $query->where('is_available', true))
            ->with(['products' => fn ($query) => $query
                ->where('is_available', true)
                ->orderByDesc('is_featured')
                ->orderBy('display_order')
                ->orderBy('name')
                ->limit(4)])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        $featuredProducts = Product::query()
            ->with('category')
            ->where('is_available', true)
            ->where('is_featured', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->orderBy('display_order')
            ->orderBy('name')
            ->limit(4)
            ->get();

        return view('home', compact('categories', 'featuredProducts'));
    }
}
