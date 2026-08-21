<?php

namespace App\Http\Requests\Secretary;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true
            && in_array($this->user()->role, [UserRole::Secretary, UserRole::Admin], true);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => is_string($this->reason) ? trim($this->reason) : $this->reason,
            'notes' => is_string($this->notes) ? trim($this->notes) : $this->notes,
        ]);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'expected_status' => ['required', Rule::enum(OrderStatus::class)],
            'reason' => [
                Rule::requiredIf(fn (): bool => in_array($this->string('status')->toString(), [OrderStatus::Rejected->value, OrderStatus::CustomerUnreachable->value], true)),
                'nullable', 'string', 'max:1000',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
