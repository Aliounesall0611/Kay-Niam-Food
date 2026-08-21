<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PromotionRequest;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function index(): View
    {
        return view('admin.promotions.index', ['promotions' => Promotion::latest()->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.promotions.create', ['promotion' => new Promotion]);
    }

    public function store(PromotionRequest $request): RedirectResponse
    {
        Promotion::create($this->data($request));

        return redirect()->route('admin.promotions.index')->with('success', 'Promotion créée.');
    }

    public function edit(Promotion $promotion): View
    {
        return view('admin.promotions.edit', compact('promotion'));
    }

    public function update(PromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($this->data($request));

        return redirect()->route('admin.promotions.index')->with('success', 'Promotion mise à jour.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        if ($promotion->redemptions()->exists()) {
            return back()->withErrors(['promotion' => 'Une promotion déjà utilisée ne peut pas être supprimée. Désactivez-la.']);
        } $promotion->delete();

        return back()->with('success', 'Promotion supprimée.');
    }

    private function data(PromotionRequest $r): array
    {
        return array_merge($r->validated(), ['is_active' => $r->boolean('is_active')]);
    }
}
