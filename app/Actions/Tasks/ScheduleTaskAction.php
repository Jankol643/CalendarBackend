<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Models\ScheduledTask;
use App\Models\Task;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

final class ScheduleTaskAction
{
    public function execute(
        Task $task,
        CarbonInterface|string $startDateTime,
        CarbonInterface|string $endDateTime,
        ?int $calendarId = null,
        ?string $titleOverride = null,
        bool $allDay = false,
        ?Model $owner = null
    ): ScheduledTask {
        return ScheduledTask::create([
            'task_id' => $task->id,
            'calendar_id' => $calendarId ?? $task->calendar_id,
            'title' => $titleOverride ?? $task->name,
            'start_datetime' => $startDateTime,
            'end_datetime' => $endDateTime,
            'all_day' => $allDay,
            'owner_type' => $owner?->getMorphClass() ?? $task->owner_type,
            'owner_id' => $owner?->getKey() ?? $task->owner_id,
        ]);
    }
}
