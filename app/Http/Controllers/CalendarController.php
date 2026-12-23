<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCalendarRequest;
use App\Http\Requests\UpdateCalendarRequest;
use App\Http\Resources\CalendarResource;
use App\Models\Calendar;
use App\Services\AppLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CalendarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $calendars = $request->user()
            ->calendars()
            ->orderByDesc('is_primary')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => CalendarResource::collection($calendars),
        ]);
    }

    public function store(StoreCalendarRequest $request): JsonResponse
    {
        $user = $request->user();
        $isFirstCalendar = !$user->calendars()->exists();

        $calendar = $user->calendars()->create([
            ...$request->validated(),
            'color' => $request->validated('color', '#039be5'),
            'timezone' => $request->validated('timezone', 'Europe/Vienna'),
            'is_primary' => $isFirstCalendar,
            'is_visible' => $request->validated('is_visible', true),
        ]);

        AppLogger::info('Calendar created', [
            'user_id' => $user->id,
            'calendar_id' => $calendar->id,
            'name' => $calendar->name,
        ]);

        return response()->json([
            'success' => true,
            'data' => new CalendarResource($calendar),
        ], 201);
    }

    public function show(Calendar $calendar): JsonResponse
    {
        Gate::authorize('view', $calendar);

        return response()->json([
            'success' => true,
            'data' => new CalendarResource($calendar),
        ]);
    }

    public function update(UpdateCalendarRequest $request, Calendar $calendar): JsonResponse
    {
        $calendar->update($request->validated());

        AppLogger::info('Calendar updated', [
            'user_id' => $request->user()->id,
            'calendar_id' => $calendar->id,
            'changes' => $calendar->getChanges(),
        ]);

        return response()->json([
            'success' => true,
            'data' => new CalendarResource($calendar),
        ]);
    }

    public function destroy(Calendar $calendar): JsonResponse
    {
        Gate::authorize('delete', $calendar);

        if ($calendar->is_primary) {
            return response()->json([
                'success' => false,
                'message' => 'Your primary calendar cannot be deleted.',
            ], 422);
        }

        $calendar->delete();

        AppLogger::debug("Calendar {$calendar->id} deleted successfully.");

        return response()->json([
            'success' => true,
            'message' => 'Calendar deleted successfully.',
        ]);
    }
}
