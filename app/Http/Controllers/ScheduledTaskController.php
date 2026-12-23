<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\ScheduledTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ScheduledTaskController extends Controller
{
    /**
     * Get all scheduled tasks for a specific calendar.
     */
    public function getAll(Calendar $calendar): JsonResponse
    {
        Gate::authorize('view', $calendar);

        $scheduledTasks = ScheduledTask::with(['task'])
            ->where('calendar_id', $calendar->id)
            ->orderBy('start_datetime')
            ->get();

        return response()->json($scheduledTasks);
    }

    /**
     * Get scheduled tasks by upload ID for a specific calendar.
     */
    public function getByUploadId(Request $request, Calendar $calendar): JsonResponse
    {
        Gate::authorize('view', $calendar);

        $uploadId = $request->header('X-Upload-ID');

        if (!is_string($uploadId) || $uploadId === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing X-Upload-ID header.',
            ], 400);
        }

        $scheduledTasks = ScheduledTask::with(['task'])
            ->where('calendar_id', $calendar->id)
            ->byUpload($uploadId)
            ->orderBy('start_datetime')
            ->get();

        return response()->json($scheduledTasks);
    }

    /**
     * Get scheduled tasks by date range for a specific calendar.
     */
    public function getByDateRange(Request $request, Calendar $calendar): JsonResponse
    {
        Gate::authorize('view', $calendar);

        $uploadId = $request->header('X-Upload-ID');

        if (!is_string($uploadId) || $uploadId === '') {
            return response()->json([
                'success' => false,
                'message' => 'Missing X-Upload-ID header.',
            ], 400);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $scheduledTasks = ScheduledTask::with(['task'])
            ->where('calendar_id', $calendar->id)
            ->byUpload($uploadId)
            ->betweenDates($validated['start_date'], $validated['end_date'])
            ->orderBy('start_datetime')
            ->get();

        return response()->json($scheduledTasks);
    }
}
