<?php

use Illuminate\Support\Facades\Schedule;

// Email each employee a digest of tasks due soon, every weekday at 08:00.
Schedule::command('tasks:remind')->weekdays()->at('08:00');
