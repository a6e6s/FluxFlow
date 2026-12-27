<?php

use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskAttachmentController;
use App\Http\Controllers\Api\TaskController;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Routing\Route as RouteBinding;
use Illuminate\Support\Facades\Route;

Route::bind('project', function (string $value) {
    $user = request()->user();

    abort_unless($user !== null, 401);

    return $user->projects()->whereKey($value)->firstOrFail();
});

Route::bind('task', function (string $value, RouteBinding $route) {
    $project = $route->parameter('project');

    abort_unless($project instanceof Project, 404);

    return $project->tasks()->whereKey($value)->firstOrFail();
});

Route::bind('attachment', function (string $value, RouteBinding $route) {
    $task = $route->parameter('task');

    abort_unless($task instanceof Task, 404);

    return $task->attachments()->whereKey($value)->firstOrFail();
});

Route::prefix('v1')
    ->as('api.v1.')
    ->group(function (): void {
        Route::apiResource('projects', ProjectController::class);
        Route::apiResource('projects.tasks', TaskController::class);
        Route::apiResource('projects.tasks.attachments', TaskAttachmentController::class)
            ->only(['index', 'store', 'destroy']);
        Route::get('projects/{project}/tasks/{task}/attachments/{attachment}/download', [TaskAttachmentController::class, 'download'])
            ->name('projects.tasks.attachments.download');

        Route::prefix('home')
            ->as('home.')
            ->group(function (): void {
                Route::get('summary', [HomeController::class, 'summary'])->name('summary');
                Route::get('due-soon', [HomeController::class, 'dueSoon'])->name('due-soon');
                Route::get('upcoming-deadlines', [HomeController::class, 'upcomingDeadlines'])->name('upcoming-deadlines');
                Route::get('my-tasks', [HomeController::class, 'myTasks'])->name('my-tasks');
                Route::get('project-progress', [HomeController::class, 'projectProgress'])->name('project-progress');
                Route::get('effort-load', [HomeController::class, 'effortLoad'])->name('effort-load');
                Route::get('recent-activity', [HomeController::class, 'recentActivity'])->name('recent-activity');
                Route::get('invitations', [HomeController::class, 'invitations'])->name('invitations');
            });
    });
