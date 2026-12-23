<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Actions\Categories\ResolveCategoryPathAction;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

final class UpdateTaskAction
{
    public function __construct(
        private readonly ResolveCategoryPathAction $resolveCategoryPath
    ) {}

    /**
     * @param array<string, mixed> $attributes
     * @param array<int, int|string|array<int, string>>|null $categories
     */
    public function execute(Task $task, array $attributes, ?array $categories = null): Task
    {
        return DB::transaction(function () use ($task, $attributes, $categories): Task {
            $task->update($attributes);

            if ($categories !== null) {
                $ids = [];
                foreach ($categories as $entry) {
                    if (is_int($entry)) {
                        $ids[] = $entry;
                        continue;
                    }

                    $path = is_array($entry) ? $entry : [$entry];
                    $category = $this->resolveCategoryPath->execute($path, $task->owner);
                    if ($category !== null) {
                        $ids[] = $category->id;
                    }
                }

                $task->categories()->sync(array_values(array_unique($ids)));
            }

            return $task->fresh(['categories', 'allSubTasks']);
        });
    }
}
