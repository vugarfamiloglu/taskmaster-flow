<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index()
    {
        return Employee::withCount([
            'tasks',
            'tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', 'done'),
        ])->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        return response()->json(Employee::create($this->validateEmployee($request)), 201);
    }

    public function show(Employee $employee)
    {
        return $employee->loadCount(['tasks', 'tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', 'done')]);
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->update($this->validateEmployee($request, $employee));
        return $employee;
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        return response()->noContent();
    }

    private function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        $required = $employee ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'email' => [$required, 'email', Rule::unique('employees', 'email')->ignore($employee)],
            'role' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:7'],
            'weekly_capacity' => ['nullable', 'integer', 'min:1', 'max:80'],
        ]);
    }
}
