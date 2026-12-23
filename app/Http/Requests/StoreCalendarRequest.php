<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Any authenticated user can create a calendar
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim(strip_tags((string) $this->input('name')))]);
        }

        if ($this->has('description') && $this->input('description') !== null) {
            $this->merge(['description' => strip_tags((string) $this->input('description'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('calendars')->where('user_id', $this->user()->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'timezone' => ['nullable', 'timezone', 'max:64'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The calendar name is required.',
            'name.max' => 'The calendar name cannot exceed 255 characters.',
            'name.unique' => 'A calendar with this name already exists.',
            'color.regex' => 'The color must be a valid hex code (e.g., #039be5).',
        ];
    }
}
