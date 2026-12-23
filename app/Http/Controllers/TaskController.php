<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Tasks\CreateTaskAction;
use App\Actions\Tasks\UpdateTaskAction;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Calendar;
use App\Models\Task;
use App\Services\AppLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TaskController extends Controller
{
    public function index(Request $request, Calendar $calendar): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        $tasks = Task::query()
            ->where('calendar_id', $calendar->id)
            ->rootTasks() // Fetch top-level tasks; load nested subtasks cleanly
            ->with(['categories', 'allSubTasks'])
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json($tasks);
    }

    public function store(
        StoreTaskRequest $request,
        Calendar $calendar,
        CreateTaskAction $createTask
    ): JsonResponse {
        $validated = $request->validated();
        $categories = $validated['categories'] ?? [];
        unset($validated['categories']);

        $validated['calendar_id'] = $calendar->id;

        // Automatically attaches polymorphic owner (User now, Team later) & 3-level categories
        $task = $createTask->execute(
            attributes: $validated,
            categories: $categories,
            owner: $request->user()
        );

        AppLogger::info("Task created: {$task->id} in calendar {$calendar->id}");

        return response()->json($task, 201);
    }

    public function show(Calendar $calendar, Task $task): JsonResponse
    {
        abort_if($task->calendar_id !== $calendar->id, 404);

        $task->load(['categories', 'allSubTasks', 'scheduledTasks']);

        return response()->json($task)
            ->header('Cache-Control', 'private, max-age=60');
    }

    public function update(
        UpdateTaskRequest $request,
        Calendar $calendar,
        Task $task,
        UpdateTaskAction $updateTask
    ): JsonResponse {
        $validated = $request->validated();
        $hasCategories = array_key_exists('categories', $validated);
        $categories = $hasCategories ? ($validated['categories'] ?? []) : null;
        unset($validated['categories']);

        $updatedTask = $updateTask->execute(
            task: $task,
            attributes: $validated,
            categories: $categories
        );

        return response()->json($updatedTask);
    }

    public function destroy(Calendar $calendar, Task $task): JsonResponse
    {
        abort_if($task->calendar_id !== $calendar->id, 404);

        $task->delete();

        AppLogger::info("Task soft-deleted: {$task->id}");

        return response()->json(null, 204);
    }
}
