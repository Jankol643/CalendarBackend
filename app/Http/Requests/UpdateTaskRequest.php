<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Calendar;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

final class UpdateTaskRequest extends FormRequest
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

        /** @var Task|null $task */
        $task = $this->route('task');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', new Enum(TaskStatus::class)],
            'priority' => ['sometimes', new Enum(TaskPriority::class)],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'completed_at' => ['sometimes', 'nullable', 'date'],
            'duration' => ['sometimes', 'integer', 'min:0'],
            'categories' => ['sometimes', 'array'],
'categories.*' => ['required'], // Accepts int ID, string, or array path
            'parent_task_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::notIn([$task?->id]),
                Rule::exists('tasks', 'id')->where('calendar_id', $calendar?->id),
            ],
            'sort_order' => ['sometimes', 'integer'],
            'metadata' => ['sometimes', 'array'],
        ];
    }
}
