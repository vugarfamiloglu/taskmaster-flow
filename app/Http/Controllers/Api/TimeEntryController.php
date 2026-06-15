<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Support\Carbon;

class TimeEntryController extends Controller
{
    /** Start a timer on a task. Stops any other running timer first (single active timer). */
    public function start(Task $task)
    {
        TimeEntry::whereNull('stopped_at')->get()->each(fn (TimeEntry $e) => $this->close($e));

        $entry = $task->timeEntries()->create([
            'employee_id' => $task->employee_id,
            'started_at' => now(),
        ]);

        // Moving a task into active tracking implies it is in progress.
        if ($task->status === 'pending') {
            $task->update(['status' => 'doing']);
        }

        return response()->json([
            'entry' => $entry,
            'task' => $task->fresh(['project:id,name,color', 'employee:id,name,color', 'tags'])
                ->loadSum('timeEntries as time_entries_sum_seconds', 'seconds'),
        ], 201);
    }

    public function stop(Task $task)
    {
        $entry = $task->timeEntries()->whereNull('stopped_at')->latest('started_at')->first();
        if ($entry) {
            $this->close($entry);
        }

        return response()->json([
            'entry' => $entry?->fresh(),
            'task' => $task->fresh(['project:id,name,color', 'employee:id,name,color', 'tags'])
                ->loadSum('timeEntries as time_entries_sum_seconds', 'seconds'),
        ]);
    }

    /** The currently running timer, if any. */
    public function active()
    {
        $entry = TimeEntry::with('task:id,title,project_id')->whereNull('stopped_at')->latest('started_at')->first();
        return response()->json(['active' => $entry]);
    }

    private function close(TimeEntry $entry): void
    {
        $seconds = (int) max(0, Carbon::parse($entry->started_at)->diffInSeconds(now()));
        $entry->update(['stopped_at' => now(), 'seconds' => $seconds]);
    }
}
