<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Concerns\HasPolymorphicOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Task extends Model
{
    use HasFactory, SoftDeletes, HasPolymorphicOwner;

    protected $fillable = [
        'name',
        'description',
        'status',
        'priority',
        'due_date',
        'completed_at',
        'duration',
        'calendar_id',
        'parent_task_id',
        'owner_type',
        'owner_id',
        'sort_order',
        'metadata',
        'uploaded',
    ];

    protected $casts = [
        'status' => TaskStatus::class,
        'priority' => TaskPriority::class,
        'due_date' => 'datetime',
        'completed_at' => 'datetime',
        'duration' => 'integer',
        'sort_order' => 'integer',
        'metadata' => 'array',
    ];

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'task_category_rel')->withTimestamps();
    }

    public function parentTask(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_task_id');
    }

    public function subTasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_task_id')->orderBy('sort_order');
    }

    public function allSubTasks(): HasMany
    {
        return $this->subTasks()->with('allSubTasks');
    }

    public function scheduledTasks(): HasMany
    {
        return $this->hasMany(ScheduledTask::class)->orderBy('start_datetime');
    }

    public function getScheduledDurationAttribute(): int
    {
        return (int) $this->scheduledTasks->sum(fn (ScheduledTask $st) => $st->duration);
    }

    public function getRemainingDurationAttribute(): int
    {
        return max(0, $this->duration - $this->scheduled_duration);
    }

    public function scopeRootTasks(Builder $query): Builder
    {
        return $query->whereNull('parent_task_id');
    }

    public function scopeIncomplete(Builder $query): Builder
    {
        return $query->whereNotIn('status', [TaskStatus::COMPLETED->value, TaskStatus::CANCELLED->value]);
    }
}
