<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentFilterRequest extends FormRequest
{
    /**
     * What a payment can be for.
     *
     * @var array<int, string>
     */
    public const array TYPES = ['all', 'booking', 'visa'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(['all', ...array_column(PaymentStatus::cases(), 'value')])],
            'type' => ['nullable', Rule::in(self::TYPES)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function status(): string
    {
        return $this->validated('status') ?? PaymentStatus::Paid->value;
    }

    public function type(): string
    {
        return $this->validated('type') ?? 'all';
    }

    public function search(): string
    {
        return trim((string) $this->validated('search'));
    }
}
