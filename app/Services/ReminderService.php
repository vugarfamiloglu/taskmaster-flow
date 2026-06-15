<?php

namespace App\Services;

use App\Mail\DeadlineReminder;
use App\Models\Employee;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class ReminderService
{
    /** Tasks that are not done and due within the window (default 3 days), incl. overdue. */
    public function dueSoon(int $withinDays = 3): Collection
    {
        return Task::with(['project:id,name', 'employee:id,name,email,color'])
            ->whereNotNull('employee_id')
            ->whereNotNull('deadline')
            ->where('status', '!=', 'done')
            ->whereDate('deadline', '<=', Carbon::now()->addDays($withinDays))
            ->orderBy('deadline')
            ->get();
    }

    /** Group due-soon tasks by assignee for one digest email each. */
    public function digests(int $withinDays = 3): Collection
    {
        return $this->dueSoon($withinDays)
            ->filter(fn (Task $t) => $t->employee && $t->employee->email)
            ->groupBy('employee_id');
    }

    /** Send one digest email per assignee. Returns the number of emails sent. */
    public function send(int $withinDays = 3): int
    {
        $sent = 0;
        foreach ($this->digests($withinDays) as $tasks) {
            /** @var Employee $employee */
            $employee = $tasks->first()->employee;
            Mail::to($employee->email)->send(new DeadlineReminder($employee, $tasks));
            $sent++;
        }
        return $sent;
    }
}
