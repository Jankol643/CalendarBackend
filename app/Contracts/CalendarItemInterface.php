<?php

declare(strict_types=1);

namespace App\Contracts;

use Carbon\CarbonInterface;

interface CalendarItemInterface
{
    public function getCalendarId(): string;
    public function getCalendarTitle(): string;
    public function getCalendarStart(): ?CarbonInterface;
    public function getCalendarEnd(): ?CarbonInterface;
    public function isAllDay(): bool;
    public function getCalendarColor(): ?string;
    public function getCalendarExtendedProps(): array;
}
