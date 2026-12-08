<?php

use App\Http\Controllers\TaskController;
use App\Support\UiText;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', [TaskController::class, 'home'])->name('home');
Route::prefix('projects/{project:name}')->group(function (): void {
    Route::get('/', [TaskController::class, 'index'])->name('projects.show');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('tasks/order', [TaskController::class, 'reorder'])->name('tasks.order');
    Route::patch('tasks/{task}', [TaskController::class, 'update'])->whereNumber('task')->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('tasks.destroy');
});

Route::fallback(static fn () => abort(Response::HTTP_NOT_FOUND, UiText::PAGE_NOT_FOUND));
