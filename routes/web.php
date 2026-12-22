<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Study\BookController;
use App\Http\Controllers\Study\LessonController;
use App\Http\Controllers\Study\LevelController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard');
Route::view('/dashboard', 'dashboard')->name('dashboard');

Route::get('/levels', [LevelController::class, 'index'])->name('study.levels.index');
Route::get('/levels/{level}', [LevelController::class, 'show'])->whereNumber('level')->name('study.levels.show');
Route::get('/books/{book}', [BookController::class, 'show'])->whereNumber('book')->name('study.books.show');
Route::get('/lessons/{lesson}', [LessonController::class, 'show'])->whereNumber('lesson')->name('study.lessons.show');

Route::middleware('auth')->group(function () {
    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete'])
        ->whereNumber('lesson')->name('study.lessons.complete');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
