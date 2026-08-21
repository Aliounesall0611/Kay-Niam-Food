<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DashboardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true && $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['7', '30', '90', 'custom'])],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('period') !== 'custom' || ! $this->filled(['from', 'to'])) {
                return;
            }

            $from = CarbonImmutable::createFromFormat('Y-m-d', (string) $this->input('from'));
            $to = CarbonImmutable::createFromFormat('Y-m-d', (string) $this->input('to'));

            if ($from && $to && $from->diffInDays($to) > 366) {
                $validator->errors()->add('to', 'La période personnalisée ne peut pas dépasser 366 jours.');
            }
        }];
    }
}
