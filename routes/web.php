<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectTransferController;
use App\Http\Controllers\SessionStatusController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Stan sesji dla paska "sesja wygasła" – celowo poza grupą auth (gość dostaje authenticated: false).
Route::get('/session/status', SessionStatusController::class)->name('session.status');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/tasks', [TaskSearchController::class, 'index'])->name('tasks.search');
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');
    Route::post('/projects/import', [ProjectTransferController::class, 'import'])->name('projects.import');
    Route::get('/projects/{project}/export', [ProjectTransferController::class, 'export'])->name('projects.export');
    Route::post('/projects/{project}/tasks/import', [ProjectTransferController::class, 'importTasks'])->name('projects.tasks.import');
    Route::resource('projects', ProjectController::class);
    Route::controller(TaskController::class)->group(function () {
        Route::get('/projects/{project}/tasks', 'index')->name('projects.tasks.index');
        Route::post('/projects/{project}/tasks', 'store')->name('projects.tasks.store');
        Route::get('/projects/{project}/tasks/create', 'create')->name('projects.tasks.create');
        Route::put('/projects/{project}/tasks/{task}', 'update')->name('projects.tasks.update');
        Route::get('/projects/{project}/tasks/{task}/edit', 'edit')->name('projects.tasks.edit');
        Route::patch('/tasks/{task}/status', 'updateStatus')->name('tasks.update-status');
        Route::delete('/projects/{project}/tasks/{task}', 'destroy')->name('projects.tasks.destroy');
    });
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])
        ->name('comments.store');

    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
        ->name('comments.destroy');

    Route::get('/tasks/{task}/details', [TaskController::class, 'details'])
        ->name('tasks.details');
    Route::patch('/tasks/{task}', [TaskController::class, 'quickUpdate'])
        ->name('tasks.quick-update');
});
require __DIR__.'/auth.php';
