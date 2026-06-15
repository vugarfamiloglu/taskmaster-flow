<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\ReminderService;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function __construct(private ReminderService $service) {}

    /** What the next reminder run would send, grouped per employee. */
    public function preview(Request $request)
    {
        $days = (int) $request->integer('days', 3);

        $digests = $this->service->digests($days)->map(fn ($tasks) => [
            'employee' => [
                'id' => $tasks->first()->employee->id,
                'name' => $tasks->first()->employee->name,
                'email' => $tasks->first()->employee->email,
                'color' => $tasks->first()->employee->color,
            ],
            'tasks' => $tasks->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority,
                'deadline' => $t->deadline?->toDateString(),
                'overdue' => $t->is_overdue,
                'project' => $t->project?->name,
            ])->values(),
        ])->values();

        return response()->json(['days' => $days, 'digests' => $digests, 'recipients' => $digests->count()]);
    }

    /** Actually send the reminder emails (log mailer in dev). */
    public function run(Request $request)
    {
        $days = (int) $request->integer('days', 3);
        $sent = $this->service->send($days);

        return response()->json(['sent' => $sent, 'days' => $days]);
    }
}
