<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Calendar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Calendar|null $calendar */
        $calendar = $this->route('calendar');

        return $calendar !== null && ($this->user()?->can('update', $calendar) ?? false);
    }

    public function rules(): array
    {
        /** @var Calendar|null $calendar */
        $calendar = $this->route('calendar');

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', new Enum(TaskStatus::class)],
            'priority' => ['sometimes', new Enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date'],
            'duration' => ['sometimes', 'integer', 'min:0'],
            'parent_task_id' => [
                'nullable',
                'integer',
                Rule::exists('tasks', 'id')->where('calendar_id', $calendar?->id),
            ],
            'categories' => ['sometimes', 'array'],
            'categories.*' => ['required'], // Accepts int ID, string, or array path
            'sort_order' => ['sometimes', 'integer'],
            'metadata' => ['sometimes', 'array'],
        ];
    }
}
