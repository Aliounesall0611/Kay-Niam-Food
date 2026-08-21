<?php

namespace App\Http\Requests\Secretary;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class RecordCashPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true
            && in_array($this->user()->role, [UserRole::Secretary, UserRole::Admin], true);
    }

    public function rules(): array
    {
        return ['idempotency_key' => ['required', 'uuid']];
    }
}
