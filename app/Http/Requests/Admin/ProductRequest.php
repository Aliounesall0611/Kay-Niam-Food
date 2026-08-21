<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'uuid', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('products')->ignore($this->route('product'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_xof' => ['required', 'integer', 'min:0', 'max:10000000'],
            'image' => ['nullable', File::image()->max(3 * 1024)->dimensions(Rule::dimensions()->maxWidth(3000)->maxHeight(3000))],
            'is_available' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'display_order' => ['required', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
