<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCalendarRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Delegates directly to CalendarPolicy::update()
        return $this->user()->can('update', $this->route('calendar'));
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
        $calendarId = $this->route('calendar')->id;

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                // Replaces manual duplicate query with declarative validation
                Rule::unique('calendars')
                    ->where('user_id', $this->user()->id)
                    ->ignore($calendarId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['sometimes', 'required', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'timezone' => ['sometimes', 'required', 'timezone', 'max:64'],
            'is_visible' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The calendar name is required when updating.',
            'name.unique' => 'A calendar with this name already exists.',
            'color.regex' => 'The color must be a valid hex code (e.g., #039be5).',
        ];
    }
}
