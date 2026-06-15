<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $employees = collect([
            ['name' => 'Aysel Mammadova', 'email' => 'aysel@taskmaster.test', 'role' => 'Product Lead', 'color' => '#5B5BD6', 'weekly_capacity' => 40],
            ['name' => 'Rashad Aliyev', 'email' => 'rashad@taskmaster.test', 'role' => 'Backend Engineer', 'color' => '#22B8A6', 'weekly_capacity' => 40],
            ['name' => 'Leyla Huseynova', 'email' => 'leyla@taskmaster.test', 'role' => 'Frontend Engineer', 'color' => '#FF6B6B', 'weekly_capacity' => 36],
            ['name' => 'Tural Gasimov', 'email' => 'tural@taskmaster.test', 'role' => 'Designer', 'color' => '#F59E0B', 'weekly_capacity' => 32],
            ['name' => 'Nigar Safarova', 'email' => 'nigar@taskmaster.test', 'role' => 'QA Engineer', 'color' => '#8B5CF6', 'weekly_capacity' => 40],
            ['name' => 'Kamran Verdiyev', 'email' => 'kamran@taskmaster.test', 'role' => 'DevOps', 'color' => '#0EA5E9', 'weekly_capacity' => 40],
        ])->map(fn ($e) => Employee::create($e));

        $tags = collect([
            ['name' => 'frontend', 'color' => '#5B5BD6'], ['name' => 'backend', 'color' => '#22B8A6'],
            ['name' => 'bug', 'color' => '#FF6B6B'], ['name' => 'design', 'color' => '#F59E0B'],
            ['name' => 'research', 'color' => '#8B5CF6'], ['name' => 'infra', 'color' => '#0EA5E9'],
            ['name' => 'urgent', 'color' => '#EF4444'], ['name' => 'docs', 'color' => '#10B981'],
            ['name' => 'api', 'color' => '#6366F1'], ['name' => 'ux', 'color' => '#EC4899'],
        ])->map(fn ($t) => Tag::create($t));

        $projects = collect([
            ['name' => 'Mobile App Revamp', 'color' => '#5B5BD6', 'desc' => 'Rebuild the customer mobile app with a new design system.'],
            ['name' => 'Billing Platform', 'color' => '#22B8A6', 'desc' => 'Subscription billing, invoicing and dunning workflows.'],
            ['name' => 'Marketing Website', 'color' => '#F59E0B', 'desc' => 'New marketing site, blog and SEO landing pages.'],
            ['name' => 'Data Warehouse', 'color' => '#0EA5E9', 'desc' => 'Centralised analytics warehouse and reporting pipeline.'],
            ['name' => 'Security Hardening', 'color' => '#EF4444', 'desc' => 'Pen-test remediation, audit logging and RBAC.'],
        ])->map(fn ($p, $i) => Project::create([
            'name' => $p['name'],
            'description' => $p['desc'],
            'color' => $p['color'],
            'status' => $i === 4 ? 'on_hold' : 'active',
            'start_date' => Carbon::now()->subDays(40 - $i * 5),
            'due_date' => Carbon::now()->addDays(20 + $i * 8),
        ]));

        $verbs = ['Design', 'Implement', 'Refactor', 'Test', 'Document', 'Review', 'Optimise', 'Migrate', 'Fix', 'Integrate'];
        $nouns = ['login flow', 'dashboard widgets', 'payment webhook', 'search index', 'onboarding wizard', 'report export',
            'rate limiter', 'cache layer', 'notification service', 'audit log', 'profile page', 'API gateway',
            'image pipeline', 'settings panel', 'data importer', 'role permissions', 'pricing table', 'email templates'];
        $priorities = ['low', 'medium', 'high'];
        $statuses = ['pending', 'doing', 'done'];

        $position = 0;
        foreach ($projects as $project) {
            $count = rand(9, 13);
            for ($i = 0; $i < $count; $i++) {
                $status = $statuses[array_rand($statuses)];
                $priority = $priorities[array_rand($priorities)];
                $assignee = $employees->random();

                // Spread deadlines: some overdue, some upcoming, some far out.
                $bucket = rand(1, 10);
                $deadline = match (true) {
                    $bucket <= 3 => Carbon::now()->subDays(rand(1, 12)),   // overdue / past
                    $bucket <= 7 => Carbon::now()->addDays(rand(0, 7)),    // due soon
                    default => Carbon::now()->addDays(rand(8, 30)),        // later
                };
                if ($status === 'done') {
                    $deadline = Carbon::now()->subDays(rand(1, 20));
                }

                $task = Task::create([
                    'project_id' => $project->id,
                    'employee_id' => $assignee->id,
                    'title' => $verbs[array_rand($verbs)].' '.$nouns[array_rand($nouns)],
                    'description' => 'Auto-seeded task for demonstration of the tracker.',
                    'priority' => $priority,
                    'status' => $status,
                    'start_date' => Carbon::now()->subDays(rand(2, 25)),
                    'deadline' => $deadline,
                    'estimate_hours' => [2, 3, 5, 8, 13][array_rand([2, 3, 5, 8, 13])],
                    'position' => $position++,
                    'completed_at' => $status === 'done' ? Carbon::now()->subDays(rand(0, 10)) : null,
                ]);

                $task->tags()->sync($tags->random(rand(1, 3))->pluck('id')->all());

                if ($status !== 'pending') {
                    $sessions = rand(1, 4);
                    for ($s = 0; $s < $sessions; $s++) {
                        $start = Carbon::now()->subDays(rand(1, 15))->setTime(rand(9, 16), 0);
                        $seconds = rand(20, 140) * 60;
                        TimeEntry::create([
                            'task_id' => $task->id,
                            'employee_id' => $assignee->id,
                            'started_at' => $start,
                            'stopped_at' => (clone $start)->addSeconds($seconds),
                            'seconds' => $seconds,
                        ]);
                    }
                }
            }
        }
    }
}
