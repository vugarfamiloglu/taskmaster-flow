<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        return response()->json([
            'kpis' => $this->kpis(),
            'projects' => $this->projects(),
            'bottleneck' => $this->bottleneck(),
            'workload' => $this->workload(),
            'status_distribution' => $this->statusDistribution(),
            'priority_distribution' => $this->priorityDistribution(),
            'upcoming' => $this->upcoming(),
        ]);
    }

    private function kpis(): array
    {
        $total = Task::count();
        $done = Task::where('status', 'done')->count();
        $overdue = Task::whereNotNull('deadline')->where('status', '!=', 'done')->whereDate('deadline', '<', now())->count();
        $trackedSeconds = (int) DB::table('time_entries')->sum('seconds');

        return [
            'total_tasks' => $total,
            'done_tasks' => $done,
            'in_progress' => Task::where('status', 'doing')->count(),
            'overdue_tasks' => $overdue,
            'completion_rate' => $total ? (int) round($done / $total * 100) : 0,
            'active_projects' => Project::where('status', 'active')->count(),
            'tracked_hours' => round($trackedSeconds / 3600, 1),
            'employees' => Employee::count(),
        ];
    }

    private function projects(): array
    {
        return Project::withCount([
            'tasks',
            'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
            'tasks as overdue_tasks_count' => fn ($q) => $q->whereNotNull('deadline')->where('status', '!=', 'done')->whereDate('deadline', '<', now()),
        ])->orderByDesc('updated_at')->get()->map(fn (Project $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'color' => $p->color,
            'status' => $p->status,
            'due_date' => $p->due_date?->toDateString(),
            'tasks_count' => $p->tasks_count,
            'done_tasks_count' => $p->done_tasks_count,
            'overdue_tasks_count' => $p->overdue_tasks_count,
            'progress' => $p->tasks_count ? (int) round($p->done_tasks_count / $p->tasks_count * 100) : 0,
        ])->all();
    }

    /** Bottleneck report: delayed tasks, grouped by project and by assignee. */
    private function bottleneck(): array
    {
        $delayed = Task::with(['project:id,name,color', 'employee:id,name,color'])
            ->whereNotNull('deadline')
            ->where('status', '!=', 'done')
            ->whereDate('deadline', '<', now())
            ->orderBy('deadline')
            ->get();

        $byProject = $delayed->groupBy('project_id')->map(fn ($tasks) => [
            'project' => $tasks->first()->project?->name ?? 'Unassigned',
            'color' => $tasks->first()->project?->color ?? '#94A3B8',
            'count' => $tasks->count(),
        ])->values();

        return [
            'delayed_count' => $delayed->count(),
            'by_project' => $byProject,
            'tasks' => $delayed->take(8)->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority,
                'deadline' => $t->deadline?->toDateString(),
                'days_late' => $t->deadline ? (int) $t->deadline->diffInDays(now()) : 0,
                'project' => $t->project?->name,
                'assignee' => $t->employee?->name,
            ])->all(),
        ];
    }

    /** Team workload: assigned + outstanding estimate hours per employee vs capacity. */
    private function workload(): array
    {
        return Employee::all()->map(function (Employee $e) {
            $open = Task::where('employee_id', $e->id)->where('status', '!=', 'done');
            $assigned = (clone $open)->count();
            $hours = (float) (clone $open)->sum('estimate_hours');
            return [
                'id' => $e->id,
                'name' => $e->name,
                'color' => $e->color,
                'capacity' => $e->weekly_capacity,
                'assigned_tasks' => $assigned,
                'open_hours' => round($hours, 1),
                'load_pct' => $e->weekly_capacity ? (int) round($hours / $e->weekly_capacity * 100) : 0,
                'done' => Task::where('employee_id', $e->id)->where('status', 'done')->count(),
            ];
        })->sortByDesc('load_pct')->values()->all();
    }

    private function statusDistribution(): array
    {
        $rows = Task::select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');
        return ['pending' => (int) ($rows['pending'] ?? 0), 'doing' => (int) ($rows['doing'] ?? 0), 'done' => (int) ($rows['done'] ?? 0)];
    }

    private function priorityDistribution(): array
    {
        $rows = Task::select('priority', DB::raw('count(*) as c'))->where('status', '!=', 'done')->groupBy('priority')->pluck('c', 'priority');
        return ['high' => (int) ($rows['high'] ?? 0), 'medium' => (int) ($rows['medium'] ?? 0), 'low' => (int) ($rows['low'] ?? 0)];
    }

    private function upcoming(): array
    {
        return Task::with(['project:id,name,color', 'employee:id,name,color'])
            ->whereNotNull('deadline')
            ->where('status', '!=', 'done')
            ->whereDate('deadline', '>=', now())
            ->whereDate('deadline', '<=', Carbon::now()->addDays(7))
            ->orderBy('deadline')
            ->take(8)
            ->get()
            ->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority,
                'deadline' => $t->deadline?->toDateString(),
                'project' => $t->project?->name,
                'assignee' => $t->employee?->name,
                'assignee_color' => $t->employee?->color,
            ])->all();
    }
}
