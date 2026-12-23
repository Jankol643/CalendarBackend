<?php

declare(strict_types=1);

namespace App\Actions\Categories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

final class ResolveCategoryPathAction
{
    /**
     * Resolves ['Level 1', 'Level 2', 'Level 3'] into nested Category records.
     *
     * @param array<int, string> $path
     */
    public function execute(array $path, ?Model $owner = null): ?Category
    {
        $parentId = null;
        $depth = 0;
        $category = null;

        foreach ($path as $segment) {
            $name = trim($segment);
            if ($name === '') {
                continue;
            }

            $query = Category::query()
                ->where('name', $name)
                ->where('parent_id', $parentId);

            if ($owner !== null) {
                $query->ownedBy($owner);
            } else {
                $query->whereNull('owner_type')->whereNull('owner_id');
            }

            $category = $query->first();

            if ($category === null) {
                $category = Category::create([
                    'name' => $name,
                    'parent_id' => $parentId,
                    'depth' => $depth,
                    'owner_type' => $owner?->getMorphClass(),
                    'owner_id' => $owner?->getKey(),
                ]);
            }

            $parentId = $category->id;
            $depth++;
        }

        return $category;
    }
}
