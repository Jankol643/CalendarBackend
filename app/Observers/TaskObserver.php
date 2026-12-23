<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\TaskStatus;
use App\Models\Task;

final class TaskObserver
{
    public function saving(Task $task): void
    {
        if ($task->isDirty('status')) {
            $task->completed_at = ($task->status === TaskStatus::COMPLETED)
                ? ($task->completed_at ?? now())
                : null;
        }
    }

    public function saved(Task $task): void
    {
        $relevantChange = $task->wasRecentlyCreated
            || $task->wasChanged(['duration', 'status', 'parent_task_id']);

        if ($relevantChange && $task->parent_task_id !== null) {
            $this->recalculateParent($task->parentTask);
        }

        if ($task->wasChanged('parent_task_id') && $task->getOriginal('parent_task_id') !== null) {
            $oldParent = Task::find($task->getOriginal('parent_task_id'));
            if ($oldParent !== null) {
                $this->recalculateParent($oldParent);
            }
        }
    }

    public function deleted(Task $task): void
    {
        if ($task->parent_task_id !== null) {
            $this->recalculateParent($task->parentTask);
        }
    }

    private function recalculateParent(?Task $parent): void
    {
        if ($parent === null) {
            return;
        }

        $subTasks = $parent->subTasks()->get();

        if ($subTasks->isEmpty()) {
            return;
        }

        $parent->duration = (int) $subTasks->sum('duration');

        $allCompleted = $subTasks->every(fn (Task $t) => $t->status === TaskStatus::COMPLETED);
        $anyActive = $subTasks->contains(fn (Task $t) => in_array($t->status, [
            TaskStatus::IN_PROGRESS,
            TaskStatus::COMPLETED,
        ], true));

        $parent->status = match (true) {
            $allCompleted => TaskStatus::COMPLETED,
            $anyActive => TaskStatus::IN_PROGRESS,
            default => TaskStatus::PENDING,
        };

        $parent->save();
    }
}
