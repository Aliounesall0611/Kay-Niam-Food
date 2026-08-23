<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    private function imageDisk()
    {
        return Storage::disk(config('filesystems.product_images_disk', 'public'));
    }

    public function index(): View
    {
        $products = Product::query()->with('category')->orderBy('display_order')->orderBy('name')->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = $this->categories();

        return view('admin.products.create', compact('categories'));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        Product::query()->create($this->data($request));

        return redirect()->route('admin.products.index')->with('status', 'Produit créé.');
    }

    public function edit(Product $product): View
    {
        $categories = $this->categories();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->data($request, $product);
        $oldImage = $product->image_path;
        $product->update($data);

        if ($request->hasFile('image') && $oldImage) {
            $this->imageDisk()->delete($oldImage);
        }

        return redirect()->route('admin.products.index')->with('status', 'Produit mis à jour.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $image = $product->image_path;
        $product->delete();

        if ($image) {
            $this->imageDisk()->delete($image);
        }

        return back()->with('status', 'Produit supprimé.');
    }

    private function data(ProductRequest $request, ?Product $product = null): array
    {
        $validated = $request->safe()->except('image');
        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['name']);
        $validated['is_available'] = $request->boolean('is_available');
        $validated['is_featured'] = $request->boolean('is_featured');

        if ($request->hasFile('image')) {
            $validated['image_path'] = $this->imageDisk()->putFile('products', $request->file('image'), 'public');
        } elseif ($product) {
            $validated['image_path'] = $product->image_path;
        }

        return $validated;
    }

    private function categories()
    {
        return Category::query()->orderBy('display_order')->orderBy('name')->get();
    }
}
