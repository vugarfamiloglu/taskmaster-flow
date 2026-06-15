<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'employee_id', 'title', 'description', 'priority',
        'status', 'start_date', 'deadline', 'estimate_hours', 'position', 'completed_at',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'deadline' => 'date:Y-m-d',
        'completed_at' => 'datetime',
        'estimate_hours' => 'float',
        'position' => 'integer',
    ];

    protected $appends = ['is_overdue', 'tracked_seconds'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'task_tag');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /** Overdue = has a deadline in the past and is not yet done. */
    public function getIsOverdueAttribute(): bool
    {
        return $this->deadline !== null
            && $this->status !== 'done'
            && $this->deadline->lt(today());
    }

    /** Total seconds tracked across all time entries (uses loaded relation when present). */
    public function getTrackedSecondsAttribute(): int
    {
        if ($this->relationLoaded('timeEntries')) {
            return (int) $this->timeEntries->sum('seconds');
        }
        return (int) ($this->time_entries_sum_seconds ?? $this->timeEntries()->sum('seconds'));
    }
}
