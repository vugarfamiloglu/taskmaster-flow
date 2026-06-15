<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TimeEntryController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [DashboardController::class, 'index']);

Route::apiResource('projects', ProjectController::class);
Route::apiResource('tasks', TaskController::class);
Route::apiResource('employees', EmployeeController::class);
Route::apiResource('tags', TagController::class);

// Time tracking (start/stop) + the currently running timer.
Route::post('tasks/{task}/timer/start', [TimeEntryController::class, 'start']);
Route::post('tasks/{task}/timer/stop', [TimeEntryController::class, 'stop']);
Route::get('timer/active', [TimeEntryController::class, 'active']);

// Deadline email reminders — list what would be sent, and trigger a send.
Route::get('reminders/preview', [ReminderController::class, 'preview']);
Route::post('reminders/run', [ReminderController::class, 'run']);
