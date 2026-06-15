<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $query = Task::with(['project:id,name,color', 'employee:id,name,color', 'tags'])
            ->withSum('timeEntries as time_entries_sum_seconds', 'seconds');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('description', 'like', $term));
        }
        if ($request->filled('priority') && $request->priority !== 'all') {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }
        if ($request->filled('tag_id')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $request->integer('tag_id')));
        }

        return $query->orderBy('status')->orderBy('position')->orderByDesc('id')->get();
    }

    public function store(Request $request)
    {
        $data = $this->validateTask($request);
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $task = Task::create($data);
        $task->tags()->sync($tags);

        return response()->json($this->fresh($task), 201);
    }

    public function show(Task $task)
    {
        return $this->fresh($task);
    }

    public function update(Request $request, Task $task)
    {
        $data = $this->validateTask($request, $task);

        // Stamp/clear completion timestamp when status flips to/from done.
        if (array_key_exists('status', $data) && $data['status'] !== $task->status) {
            $data['completed_at'] = $data['status'] === 'done' ? now() : null;
        }

        $tags = $data['tags'] ?? null;
        unset($data['tags']);

        $task->update($data);
        if ($tags !== null) {
            $task->tags()->sync($tags);
        }

        return $this->fresh($task);
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return response()->noContent();
    }

    private function validateTask(Request $request, ?Task $task = null): array
    {
        $required = $task ? 'sometimes' : 'required';

        return $request->validate([
            'project_id' => [$required, 'exists:projects,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'title' => [$required, 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high'])],
            'status' => ['sometimes', Rule::in(['pending', 'doing', 'done'])],
            'start_date' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'estimate_hours' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'position' => ['nullable', 'integer'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ]);
    }

    private function fresh(Task $task): Task
    {
        return $task->fresh(['project:id,name,color', 'employee:id,name,color', 'tags'])
            ->loadSum('timeEntries as time_entries_sum_seconds', 'seconds');
    }
}
