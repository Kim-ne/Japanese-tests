<?php

use App\Http\Controllers\Attempt\AttemptController;
use App\Http\Controllers\Exam\ExamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Study\BookController;
use App\Http\Controllers\Study\LessonController;
use App\Http\Controllers\Study\LevelController;
use App\Http\Controllers\Study\MinnaController;
use App\Models\Book;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;

Route::view('/', 'dashboard');
Route::view('/dashboard', 'dashboard')->name('dashboard');

Route::middleware(Middleware::class)->group(function () {
    Route::get('/levels', [LevelController::class, 'index'])->name('study.levels.index');
    Route::get('/levels/{level}', [LevelController::class, 'show'])->whereNumber('level')->name('study.levels.show');
    Route::get('/books/{book}', [BookController::class, 'show'])->whereNumber('book')->name('study.books.show');
    Route::get('/lessons/{lesson}', [LessonController::class, 'show'])->whereNumber('lesson')->name('study.lessons.show');

    Route::get('/study/n1', [MinnaController::class, 'index'])->defaults('courseLevel', 'N1')->name('study.n1.index');
    Route::get('/study/n1/{number}/{tab?}', [MinnaController::class, 'show'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N1_COURSE_BOOK_CODES))
        ->defaults('tab', 'grammar')->defaults('courseLevel', 'N1')->name('study.n1.show');
    Route::get('/study/n2', [MinnaController::class, 'index'])->defaults('courseLevel', 'N2')->name('study.n2.index');
    Route::get('/study/n2/{number}/{tab?}', [MinnaController::class, 'show'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N2_COURSE_BOOK_CODES))
        ->defaults('tab', 'grammar')->defaults('courseLevel', 'N2')->name('study.n2.show');
    Route::get('/study/n3/vocab', [BookController::class, 'somatome'])->name('study.n3.somatome');
    Route::get('/study/n3', [MinnaController::class, 'index'])->defaults('courseLevel', 'N3')->name('study.n3.index');
    Route::get('/study/n3/{number}/{tab?}', [MinnaController::class, 'show'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N3_COURSE_BOOK_CODES))
        ->defaults('tab', 'grammar')->defaults('courseLevel', 'N3')->name('study.n3.show');
    Route::get('/minna', [MinnaController::class, 'index'])->name('study.minna.index');
    Route::get('/minna/n4', [MinnaController::class, 'index'])->defaults('courseLevel', 'N4')->name('study.minna.n4.index');
    Route::get('/minna/n4/{number}/{tab?}', [MinnaController::class, 'show'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N4_MINNA_BOOK_CODES))
        ->defaults('tab', 'grammar')->defaults('courseLevel', 'N4')->name('study.minna.n4.show');
    Route::get('/minna/{number}/{tab?}', [MinnaController::class, 'show'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N5_MINNA_BOOK_CODES))->name('study.minna.show');
});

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

    Route::post('/study/n1/{number}/{tab}/complete', [MinnaController::class, 'complete'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N1_COURSE_BOOK_CODES))
        ->defaults('courseLevel', 'N1')->name('study.n1.complete');
    Route::post('/study/n2/{number}/{tab}/complete', [MinnaController::class, 'complete'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N2_COURSE_BOOK_CODES))
        ->defaults('courseLevel', 'N2')->name('study.n2.complete');
    Route::post('/study/n3/{number}/{tab}/complete', [MinnaController::class, 'complete'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N3_COURSE_BOOK_CODES))
        ->defaults('courseLevel', 'N3')->name('study.n3.complete');
    Route::post('/minna/n4/{number}/{tab}/complete', [MinnaController::class, 'complete'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N4_MINNA_BOOK_CODES))
        ->defaults('courseLevel', 'N4')->name('study.minna.n4.complete');

    Route::post('/minna/{number}/{tab}/complete', [MinnaController::class, 'complete'])
        ->whereNumber('number')->whereIn('tab', array_keys(Book::N5_MINNA_BOOK_CODES))->name('study.minna.complete');

    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete'])
        ->whereNumber('lesson')->name('study.lessons.complete');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
