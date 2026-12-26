<?php

namespace App\Http\Requests\Frontend;

use App\Http\Requests\Concerns\IdentifiesTraveler;
use App\Models\Visa;
use App\Rules\BangladeshiPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A visa application for one or more travelers. The person applying is traveler 1
 * (name, email, phone); the others come as companions[<n>][name|email|phone].
 * Every traveler uploads their own documents, sent as
 * documents[<traveler index>][<group index>][], in the order the visa lists its groups.
 */
class StoreVisaApplicationRequest extends FormRequest
{
    use IdentifiesTraveler;

    /**
     * Most travelers on one application.
     */
    public const int MAX_TRAVELERS = 10;

    /**
     * Most files a traveler may upload for one document.
     */
    public const int MAX_FILES = 3;

    /**
     * Largest file accepted, in kilobytes (5 MB).
     */
    public const int MAX_FILE_KB = 5120;

    /**
     * File types accepted for documents.
     *
     * @var array<int, string>
     */
    public const array FILE_TYPES = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    /**
     * Anyone can apply for a published visa (a guest gets an account); hidden visas are not found.
     */
    public function authorize(): bool
    {
        $visa = $this->route('visa');

        abort_unless($visa instanceof Visa && $visa->is_published, 404);

        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->rememberPageForLogin();

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')),
            'companions' => collect((array) $this->input('companions', []))
                ->map(fn (mixed $companion): array => [
                    'name' => trim((string) data_get($companion, 'name')),
                    'email' => strtolower(trim((string) data_get($companion, 'email'))) ?: null,
                    'phone' => trim((string) data_get($companion, 'phone')),
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companions = $this->travelerCount() - 1;
        $documentRules = [];

        foreach (range(0, $this->travelerCount() - 1) as $traveler) {
            foreach ($this->requirements() as $index => $requirement) {
                $documentRules["documents.{$traveler}.{$index}"] = [$requirement['optional'] ? 'nullable' : 'required', 'array', 'max:'.self::MAX_FILES];
                $documentRules["documents.{$traveler}.{$index}.*"] = ['file', 'mimes:'.implode(',', self::FILE_TYPES), 'max:'.self::MAX_FILE_KB];
            }
        }

        return [
            ...$this->travelerRules(),
            'travelers' => ['required', 'integer', 'between:1,'.self::MAX_TRAVELERS],
            'companions' => $companions > 0 ? ['required', 'array', "size:{$companions}"] : ['prohibited'],
            'companions.*.name' => ['required', 'string', 'max:100'],
            'companions.*.email' => ['nullable', 'email', 'max:255'],
            'companions.*.phone' => ['required', 'string', new BangladeshiPhone],
            'travel_date' => ['required', 'date', 'after_or_equal:today'],
            'message' => ['nullable', 'string', 'max:2000'],
            'documents' => ['nullable', 'array'],
            ...$documentRules,
            // Honeypot: real visitors never see or fill this field.
            'website' => ['prohibited'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            ...$this->travelerMessages(),
            'travel_date.required' => 'Choose the date you plan to travel.',
            'travel_date.after_or_equal' => 'Choose today or a later date.',
            'companions.size' => 'Fill in the details of every traveler.',
            'companions.required' => 'Fill in the details of every traveler.',
            'companions.*.name.required' => "Enter this traveler's full name.",
            'companions.*.phone.required' => "Enter this traveler's phone number.",
            'companions.*.email.email' => 'Enter a valid email address.',
        ];

        foreach (range(0, $this->travelerCount() - 1) as $traveler) {
            $whose = $this->travelerCount() === 1 ? 'your' : 'traveler '.($traveler + 1)."'s";

            foreach ($this->requirements() as $index => $requirement) {
                $key = "documents.{$traveler}.{$index}";
                $messages["{$key}.required"] = "Upload {$whose} {$requirement['title']} document.";
                $messages["{$key}.max"] = 'Upload up to '.self::MAX_FILES.' files for each document.';
                $messages["{$key}.*.file"] = 'This file could not be uploaded. Please try again.';
                $messages["{$key}.*.mimes"] = 'Upload a PDF, JPG, PNG or WEBP file.';
                $messages["{$key}.*.max"] = 'Each file must be smaller than '.(self::MAX_FILE_KB / 1024).' MB.';
            }
        }

        return $messages;
    }

    /**
     * Every traveler with the files uploaded for them, grouped by document.
     * Traveler 1 is the person applying.
     *
     * @return array<int, array{position: int, name: string, email: string|null, phone: string, documents: array<int, array{title: string, optional: bool, files: array<int, UploadedFile>}>}>
     */
    public function applicants(): array
    {
        $people = [
            ['name' => $this->validated('name'), 'email' => $this->validated('email'), 'phone' => $this->validated('phone')],
            ...array_values((array) $this->validated('companions', [])),
        ];

        return collect($people)
            ->map(fn (array $person, int $traveler): array => [
                'position' => $traveler + 1,
                'name' => (string) $person['name'],
                'email' => $person['email'] ?? null,
                'phone' => (string) $person['phone'],
                'documents' => $this->documentUploads($traveler),
            ])
            ->all();
    }

    /**
     * The number of travelers the form was sent for, kept within the allowed range
     * so the document rules can be built before validation.
     */
    private function travelerCount(): int
    {
        return max(1, min(self::MAX_TRAVELERS, (int) $this->input('travelers', 1)));
    }

    /**
     * One traveler's uploaded files, grouped by the document they were sent for.
     *
     * @return array<int, array{title: string, optional: bool, files: array<int, UploadedFile>}>
     */
    private function documentUploads(int $traveler): array
    {
        return collect($this->requirements())
            ->map(fn (array $requirement, int $index): array => [
                'title' => $requirement['title'],
                'optional' => $requirement['optional'],
                'files' => array_values(array_filter(
                    (array) $this->file("documents.{$traveler}.{$index}", []),
                    fn (mixed $file): bool => $file instanceof UploadedFile,
                )),
            ])
            ->filter(fn (array $document): bool => $document['files'] !== [])
            ->values()
            ->all();
    }

    /**
     * The document groups of the visa being applied for.
     *
     * @return array<int, array{title: string, points: array<int, string>, optional: bool}>
     */
    private function requirements(): array
    {
        $visa = $this->route('visa');

        return $visa instanceof Visa ? $visa->documentRequirements() : [];
    }
}
