<?php

namespace App\Providers;

use App\Repositories\AttemptRepository;
use App\Repositories\BookRepository;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\BookRepositoryInterface;
use App\Repositories\Contracts\ExamRepositoryInterface;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Repositories\Contracts\LevelRepositoryInterface;
use App\Repositories\ExamRepository;
use App\Repositories\LessonRepository;
use App\Repositories\LevelRepository;
use App\Services\AttemptService;
use App\Services\BookService;
use App\Services\ContentImportService;
use App\Services\Contracts\AttemptServiceInterface;
use App\Services\Contracts\BookServiceInterface;
use App\Services\Contracts\ContentImportServiceInterface;
use App\Services\Contracts\ExamServiceInterface;
use App\Services\Contracts\LessonServiceInterface;
use App\Services\Contracts\LevelServiceInterface;
use App\Services\ExamService;
use App\Services\LessonService;
use App\Services\LevelService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ContentImportServiceInterface::class, ContentImportService::class);
        $this->app->bind(ExamServiceInterface::class, ExamService::class);
        $this->app->bind(AttemptServiceInterface::class, AttemptService::class);
        $this->app->bind(ExamRepositoryInterface::class, ExamRepository::class);
        $this->app->bind(AttemptRepositoryInterface::class, AttemptRepository::class);
        $this->app->bind(LevelRepositoryInterface::class, LevelRepository::class);
        $this->app->bind(BookRepositoryInterface::class, BookRepository::class);
        $this->app->bind(LessonRepositoryInterface::class, LessonRepository::class);
        $this->app->bind(LevelServiceInterface::class, LevelService::class);
        $this->app->bind(BookServiceInterface::class, BookService::class);
        $this->app->bind(LessonServiceInterface::class, LessonService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
