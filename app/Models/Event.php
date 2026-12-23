<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\CalendarItemInterface;
use App\Models\Concerns\HasPolymorphicOwner;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Event extends Model implements CalendarItemInterface
{
    use HasFactory, SoftDeletes, HasPolymorphicOwner;

    protected $fillable = [
        'title',
        'description',
        'start_datetime',
        'end_datetime',
        'timezone',
        'all_day',
        'location',
        'calendar_id',
        'uploaded',
        'owner_type',
        'owner_id',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'all_day' => 'boolean',
    ];

    public function locationRelation(): HasOne
    {
        return $this->hasOne(Location::class);
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    /*
    |--------------------------------------------------------------------------
    | CalendarItemInterface Implementation
    |--------------------------------------------------------------------------
    */

    public function getCalendarId(): string
    {
        return "event_{$this->id}";
    }

    public function getCalendarTitle(): string
    {
        return $this->title;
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
        return null;
    }

    public function getCalendarExtendedProps(): array
    {
        return [
            'type' => 'event',
            'raw_id' => $this->id,
            'description' => $this->description,
            'location' => $this->location,
        ];
    }
}
