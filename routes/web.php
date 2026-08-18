<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductivityController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginChoice'])->name('login');
    Route::get('/login/{role}', [AuthController::class, 'showLogin'])->name('login.role');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/login/{role}', [AuthController::class, 'login'])->name('login.attempt.role');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register.form');
    Route::post('/register', [AuthController::class, 'register'])->name('register');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [ProductivityController::class, 'index'])->name('dashboard');
    Route::get('/tools/{module}', [ProductivityController::class, 'module'])->name('tools.show');
    Route::post('/admin/users', [ProductivityController::class, 'storeUser'])->name('admin.users.store');
    Route::post('/items', [ProductivityController::class, 'store'])->name('items.store');
    Route::get('/items/{item}/edit', [ProductivityController::class, 'edit'])->name('items.edit');
    Route::put('/items/{item}', [ProductivityController::class, 'update'])->name('items.update');
    Route::patch('/items/{item}/toggle', [ProductivityController::class, 'toggle'])->name('items.toggle');
    Route::delete('/items/{item}', [ProductivityController::class, 'destroy'])->name('items.destroy');

    // Subtasks (To-do checklist)
    Route::post('/items/{item}/subtasks', [\App\Http\Controllers\SubtaskController::class, 'store'])->name('subtasks.store');
    Route::patch('/subtasks/{subtask}/toggle', [\App\Http\Controllers\SubtaskController::class, 'toggle'])->name('subtasks.toggle');
    Route::delete('/subtasks/{subtask}', [\App\Http\Controllers\SubtaskController::class, 'destroy'])->name('subtasks.destroy');

    // Habit completions (mark habit done for a date)
    Route::post('/items/{item}/habit-completions', [\App\Http\Controllers\HabitCompletionController::class, 'store'])->name('habit-completions.store');
    Route::delete('/items/{item}/habit-completions/{date}', [\App\Http\Controllers\HabitCompletionController::class, 'destroy'])->name('habit-completions.destroy');

    // Tags (autosuggest + management)
    Route::get('/tags', [\App\Http\Controllers\TagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [\App\Http\Controllers\TagController::class, 'store'])->name('tags.store');
    Route::delete('/tags/{tag}', [\App\Http\Controllers\TagController::class, 'destroy'])->name('tags.destroy');

    // TinyMCE image upload
    Route::post('/uploads/tinymce-image', [\App\Http\Controllers\AttachmentController::class, 'uploadImage'])->name('uploads.tinymce');

    // Attachments
    Route::delete('/attachments/{attachment}', [\App\Http\Controllers\AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Detach tag from item
    Route::delete('/items/{item}/tags/{tag}', [\App\Http\Controllers\ProductivityController::class, 'detachTag'])->name('items.tags.detach');

    // Kanban board (view still served by ProductivityController to preserve existing route)
    Route::get('/boards', [\App\Http\Controllers\KanbanController::class, 'index'])->name('boards.index');

    // Kanban API for cards and reorder
    Route::post('/kanban/cards', [\App\Http\Controllers\KanbanController::class, 'storeCard'])->name('kanban.cards.store');
    Route::patch('/kanban/cards/{card}', [\App\Http\Controllers\KanbanController::class, 'updateCard'])->name('kanban.cards.update');
    Route::delete('/kanban/cards/{card}', [\App\Http\Controllers\KanbanController::class, 'destroyCard'])->name('kanban.cards.destroy');
    Route::post('/kanban/reorder', [\App\Http\Controllers\KanbanController::class, 'reorder'])->name('kanban.reorder');

    // Legacy quick-move for items (kept)
    Route::patch('/items/{item}/move', [\App\Http\Controllers\ProductivityController::class, 'move'])->name('items.move');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
