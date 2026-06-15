<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index()
    {
        return Project::withCount([
            'tasks',
            'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
        ])->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $project = Project::create($this->validateProject($request));
        return response()->json($project, 201);
    }

    public function show(Project $project)
    {
        $project->loadCount([
            'tasks',
            'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
        ]);
        $project->setRelation('tasks', $project->tasks()
            ->with(['employee:id,name,color', 'tags'])
            ->withSum('timeEntries as time_entries_sum_seconds', 'seconds')
            ->orderBy('start_date')
            ->orderBy('deadline')
            ->get());

        return $project;
    }

    public function update(Request $request, Project $project)
    {
        $project->update($this->validateProject($request, true));
        return $project->loadCount(['tasks', 'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done')]);
    }

    public function destroy(Project $project)
    {
        $project->delete();
        return response()->noContent();
    }

    private function validateProject(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:7'],
            'status' => ['sometimes', Rule::in(['active', 'on_hold', 'completed', 'archived'])],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
        ]);
    }
}
