<?php

namespace App\Http\Requests\Admin;

use App\Enums\DiscountType;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true && $this->user()->role === UserRole::Admin;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => strtoupper(trim((string) $this->code))]);
    }

    public function rules(): array
    {
        $id = $this->route('promotion')?->id;

        return [
            'name' => ['required', 'string', 'max:160'], 'code' => ['required', 'regex:/^[A-Z0-9-]+$/', 'max:40', Rule::unique('promotions', 'code')->ignore($id)],
            'discount_type' => ['required', Rule::enum(DiscountType::class)], 'value' => ['required', 'integer', 'min:1', Rule::when($this->discount_type === 'percentage', ['max:100'])],
            'minimum_order_xof' => ['required', 'integer', 'min:0'], 'maximum_discount_xof' => ['nullable', 'integer', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'is_active' => ['nullable', 'boolean'],
        ];
    }
}
