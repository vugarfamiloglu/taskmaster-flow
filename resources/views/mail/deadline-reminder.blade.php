<x-mail::message>
# Hi {{ $employee->name }},

You have **{{ $tasks->count() }}** task(s) due soon. Please review them:

<x-mail::table>
| Task | Project | Priority | Deadline |
| :--- | :------ | :------- | :------- |
@foreach ($tasks as $task)
| {{ $task->title }} | {{ $task->project?->name ?? '—' }} | {{ ucfirst($task->priority) }} | {{ $task->deadline?->format('M j, Y') }}{{ $task->is_overdue ? ' ⚠️ overdue' : '' }} |
@endforeach
</x-mail::table>

<x-mail::button :url="config('app.url')">
Open TaskMaster Flow
</x-mail::button>

Stay on top of your work,<br>
{{ config('app.name') }}
</x-mail::message>
