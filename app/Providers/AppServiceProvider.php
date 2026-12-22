<?php

namespace App\Providers;

use App\Repositories\BookRepository;
use App\Repositories\Contracts\BookRepositoryInterface;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Repositories\Contracts\LevelRepositoryInterface;
use App\Repositories\LessonRepository;
use App\Repositories\LevelRepository;
use App\Services\BookService;
use App\Services\Contracts\BookServiceInterface;
use App\Services\Contracts\LessonServiceInterface;
use App\Services\Contracts\LevelServiceInterface;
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
