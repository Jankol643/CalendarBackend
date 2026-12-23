<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\Event;
use App\Services\AppLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    private function validateEventRequest(Request $request, bool $isUpdate = false): array
    {
        $requiredRule = $isUpdate ? 'sometimes' : 'required';

        $validated = $request->validate([
            'title' => [$requiredRule, 'string', 'max:255'],
            'start_datetime' => [$requiredRule, 'date'],
            'end_datetime' => [$requiredRule, 'date'],
            'timezone' => [$requiredRule, 'timezone', 'max:64'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['start_datetime'], $validated['end_datetime'])) {
            $start = Carbon::parse($validated['start_datetime'])->utc();
            $end = Carbon::parse($validated['end_datetime'])->utc();

            if ($isUpdate ? $start->gt($end) : $start->gte($end)) {
                throw ValidationException::withMessages([
                    'end_datetime' => ['The end datetime must be after the start datetime.'],
                ]);
            }
        }

        return $validated;
    }

    public function index(Request $request, Calendar $calendar): JsonResponse
    {
        Gate::authorize('view', $calendar);

        $events = $calendar->events()->orderBy('start_datetime')->get();

        AppLogger::info('Fetched events for calendar', [
            'calendar_id' => $calendar->id,
            'event_count' => $events->count(),
            'user_id' => $request->user()->id,
        ]);

        return response()->json($events);
    }

    public function store(Request $request, Calendar $calendar): JsonResponse
    {
        Gate::authorize('update', $calendar);

        $validated = $this->validateEventRequest($request);

        $event = DB::transaction(static function () use ($validated, $calendar): Event {
            return $calendar->events()->create([
                'title' => trim(strip_tags($validated['title'])),
                'description' => isset($validated['description']) ? strip_tags($validated['description']) : null,
                'location' => isset($validated['location']) ? strip_tags($validated['location']) : null,
                'start_datetime' => Carbon::parse($validated['start_datetime'])->utc(),
                'end_datetime' => Carbon::parse($validated['end_datetime'])->utc(),
                'timezone' => $validated['timezone'],
            ]);
        });

        AppLogger::info('Event created successfully', [
            'event_id' => $event->id,
            'calendar_id' => $calendar->id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($event, 201);
    }

    public function show(Request $request, Calendar $calendar, Event $event): JsonResponse
    {
        Gate::authorize('view', $calendar);

        $userTimezone = $request->user()->timezone ?? $event->timezone ?? 'UTC';

        return response()->json([
            'id' => $event->id,
            'calendar_id' => $event->calendar_id,
            'title' => $event->title,
            'start_datetime' => Carbon::parse($event->start_datetime, 'UTC')
                ->setTimezone($userTimezone)
                ->format('Y-m-d\TH:i:s\Z'),
            'end_datetime' => Carbon::parse($event->end_datetime, 'UTC')
                ->setTimezone($userTimezone)
                ->format('Y-m-d\TH:i:s\Z'),
            'location' => $event->location,
            'description' => $event->description,
            'timezone' => $event->timezone,
        ]);
    }

    public function update(Request $request, Calendar $calendar, Event $event): JsonResponse
    {
        Gate::authorize('update', $calendar);

        $validated = $this->validateEventRequest($request, true);

        if (isset($validated['title'])) {
            $validated['title'] = trim(strip_tags($validated['title']));
        }

        if (array_key_exists('description', $validated) && $validated['description'] !== null) {
            $validated['description'] = strip_tags($validated['description']);
        }

        if (array_key_exists('location', $validated) && $validated['location'] !== null) {
            $validated['location'] = strip_tags($validated['location']);
        }

        if (isset($validated['start_datetime'])) {
            $validated['start_datetime'] = Carbon::parse($validated['start_datetime'])->utc();
        }

        if (isset($validated['end_datetime'])) {
            $validated['end_datetime'] = Carbon::parse($validated['end_datetime'])->utc();
        }

        $finalStart = $validated['start_datetime'] ?? Carbon::parse($event->start_datetime)->utc();
        $finalEnd = $validated['end_datetime'] ?? Carbon::parse($event->end_datetime)->utc();

        if ($finalStart->gt($finalEnd)) {
            throw ValidationException::withMessages([
                'end_datetime' => ['The end datetime must be after the start datetime.'],
            ]);
        }

        DB::transaction(static fn () => $event->update($validated));

        AppLogger::info('Event updated successfully', [
            'event_id' => $event->id,
            'calendar_id' => $calendar->id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($event);
    }

    public function destroy(Request $request, Calendar $calendar, Event $event): JsonResponse
    {
        Gate::authorize('update', $calendar);

        DB::transaction(static fn () => $event->delete());

        AppLogger::info('Event deleted', [
            'event_id' => $event->id,
            'calendar_id' => $calendar->id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json(null, 204);
    }
}
