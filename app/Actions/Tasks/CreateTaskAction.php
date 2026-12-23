<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Actions\Categories\ResolveCategoryPathAction;
use App\Models\Task;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class CreateTaskAction
{
    public function __construct(
        private readonly ResolveCategoryPathAction $resolveCategoryPath
    ) {}

    /**
     * @param array<string, mixed> $attributes
     * @param array<int, int|string|array<int, string>> $categories
     */
    public function execute(array $attributes, array $categories = [], ?Model $owner = null): Task
    {
        return DB::transaction(function () use ($attributes, $categories, $owner): Task {
            if ($owner !== null) {
                $attributes['owner_type'] = $owner->getMorphClass();
                $attributes['owner_id'] = $owner->getKey();
            }

            $task = Task::create($attributes);

            if ($categories !== []) {
                $ids = [];
                foreach ($categories as $entry) {
                    if (is_int($entry)) {
                        $ids[] = $entry;
                        continue;
                    }

                    $path = is_array($entry) ? $entry : [$entry];
                    $category = $this->resolveCategoryPath->execute($path, $owner);
                    if ($category !== null) {
                        $ids[] = $category->id;
                    }
                }

                $task->categories()->sync(array_values(array_unique($ids)));
            }

            return $task->load(['categories', 'subTasks']);
        });
    }
}
