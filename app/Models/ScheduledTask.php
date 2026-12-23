<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\CalendarItemInterface;
use App\Models\Concerns\HasPolymorphicOwner;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ScheduledTask extends Model implements CalendarItemInterface
{
    use HasFactory, SoftDeletes, HasPolymorphicOwner;

    protected $table = 'scheduled_tasks';

    protected $fillable = [
        'task_id',
        'calendar_id',
        'title',
        'start_datetime',
        'end_datetime',
        'timezone',
        'all_day',
        'uploaded',
        'owner_type',
        'owner_id',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'all_day' => 'boolean',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function scopeByUpload(Builder $query, mixed $uploadId): Builder
    {
        return $query->where('uploaded', $uploadId);
    }

    public function scopeBetweenDates(Builder $query, CarbonInterface|string $startDate, CarbonInterface|string $endDate): Builder
    {
        return $query->where('start_datetime', '<', $endDate)
                     ->where('end_datetime', '>', $startDate);
    }

    public function scopeByCalendar(Builder $query, int $calendarId): Builder
    {
        return $query->where('calendar_id', $calendarId);
    }

    public function getDurationAttribute(): int
    {
        if ($this->start_datetime && $this->end_datetime) {
            return (int) $this->start_datetime->diffInMinutes($this->end_datetime);
        }

        return 0;
    }

    public function overlapsWith(CarbonInterface|string $startDateTime, CarbonInterface|string $endDateTime): bool
    {
        return $this->start_datetime < $endDateTime
            && $this->end_datetime > $startDateTime;
    }

    /*
    |--------------------------------------------------------------------------
    | CalendarItemInterface Implementation
    |--------------------------------------------------------------------------
    */

    public function getCalendarId(): string
    {
        return "scheduled_task_{$this->id}";
    }

    public function getCalendarTitle(): string
    {
        return $this->title ?? $this->task?->name ?? 'Scheduled Task';
    }

    public function getCalendarStart(): ?CarbonInterface
    {
        return $this->start_datetime;
    }

    public function getCalendarEnd(): ?CarbonInterface
    {
        return $this->end_datetime;
    }

    public function isAllDay(): bool
    {
        return $this->all_day;
    }

    public function getCalendarColor(): ?string
    {
        return $this->task?->categories->first()?->color;
    }

    public function getCalendarExtendedProps(): array
    {
        return [
            'type' => 'scheduled_task',
            'raw_id' => $this->id,
            'task_id' => $this->task_id,
            'status' => $this->task?->status?->value,
            'priority' => $this->task?->priority?->value,
            'duration' => $this->duration,
        ];
    }
}
