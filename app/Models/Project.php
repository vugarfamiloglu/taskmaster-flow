<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'color', 'status', 'start_date', 'due_date'];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Completion percentage (0–100) from done vs total tasks. */
    public function getProgressAttribute(): int
    {
        $total = $this->tasks_count ?? $this->tasks()->count();
        if ($total === 0) {
            return 0;
        }
        $done = $this->done_tasks_count ?? $this->tasks()->where('status', 'done')->count();
        return (int) round($done / $total * 100);
    }

    protected $appends = ['progress'];
}
