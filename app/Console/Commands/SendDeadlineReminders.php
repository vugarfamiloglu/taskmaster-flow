<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    protected $signature = 'tasks:remind {--days=3 : Deadline window in days}';

    protected $description = 'Email each employee a digest of their tasks due within the window';

    public function handle(ReminderService $service): int
    {
        $days = (int) $this->option('days');
        $sent = $service->send($days);

        $this->info("Sent {$sent} deadline reminder email(s) for tasks due within {$days} day(s).");

        return self::SUCCESS;
    }
}
