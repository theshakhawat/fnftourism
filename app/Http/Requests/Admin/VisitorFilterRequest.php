<?php

namespace App\Http\Requests\Admin;

use App\Models\Visitor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VisitorFilterRequest extends FormRequest
{
    /**
     * Day ranges the charts can cover.
     *
     * @var array<int, int>
     */
    public const array RANGES = [7, 30, 90];

    public const int DEFAULT_RANGE = 30;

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
            'range' => ['nullable', 'integer', Rule::in(self::RANGES)],
            'device' => ['nullable', Rule::in([Visitor::DEVICE_DESKTOP, Visitor::DEVICE_MOBILE, Visitor::DEVICE_TABLET])],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function range(): int
    {
        return (int) ($this->validated('range') ?? self::DEFAULT_RANGE);
    }

    /**
     * @return array{device: string, country: string, search: string}
     */
    public function filters(): array
    {
        return [
            'device' => (string) $this->validated('device'),
            'country' => strtoupper((string) $this->validated('country')),
            'search' => trim((string) $this->validated('search')),
        ];
    }
}
