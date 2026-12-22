<?php

use App\Http\Controllers\Attempt\AttemptController;
use App\Http\Controllers\Exam\ExamController;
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

Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
Route::get('/exams/{exam}', [ExamController::class, 'show'])->whereNumber('exam')->name('exams.show');

Route::middleware('auth')->group(function () {
    Route::post('/exams/{exam}/start', [ExamController::class, 'start'])
        ->whereNumber('exam')->name('exams.start');
    Route::get('/attempts/{attempt}/sections/{section}', [AttemptController::class, 'section'])
        ->whereNumber(['attempt', 'section'])->name('attempts.sections.show');
    Route::get('/attempts/{attempt}/sections/{section}/audio/{source}/{item}', [AttemptController::class, 'audio'])
        ->whereNumber(['attempt', 'section', 'item'])->whereIn('source', ['question', 'passage'])->name('attempts.sections.audio');
    Route::post('/attempts/{attempt}/answers', [AttemptController::class, 'saveAnswer'])
        ->whereNumber('attempt')->middleware('throttle:exam-autosave')->name('attempts.answers.store');
    Route::post('/attempts/{attempt}/sections/{section}/submit', [AttemptController::class, 'submit'])
        ->whereNumber(['attempt', 'section'])->name('attempts.sections.submit');
    Route::get('/attempts', [AttemptController::class, 'index'])->name('attempts.index');
    Route::get('/attempts/{attempt}/review', [AttemptController::class, 'review'])
        ->whereNumber('attempt')->name('attempts.review');
    Route::get('/attempts/{attempt}', [AttemptController::class, 'show'])
        ->whereNumber('attempt')->name('attempts.show');

    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete'])
        ->whereNumber('lesson')->name('study.lessons.complete');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
