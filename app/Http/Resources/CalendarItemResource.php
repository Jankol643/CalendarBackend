<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Contracts\CalendarItemInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CalendarItemInterface
 */
final class CalendarItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getCalendarId(),
            'title' => $this->getCalendarTitle(),
            'start' => $this->getCalendarStart()?->toIso8601String(),
            'end' => $this->getCalendarEnd()?->toIso8601String(),
            'allDay' => $this->isAllDay(),
            'backgroundColor' => $this->getCalendarColor(),
            'extendedProps' => $this->getCalendarExtendedProps(),
        ];
    }
}
