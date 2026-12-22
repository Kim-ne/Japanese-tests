<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-0">{{ auth()->check() ? 'Trang cá nhân' : 'Ôn tập và thi thử JLPT' }}</h1>
    </x-slot>

    @auth
        <p class="mb-0">Xin chào, {{ auth()->user()->name }}.</p>
    @else
        <p class="mb-0">Bạn đang truy cập với tư cách khách.</p>
    @endauth
    <div class="d-flex flex-wrap gap-2 mt-3">
        <a href="{{ route('study.levels.index') }}" class="btn btn-primary">Mở bài ôn tập</a>
        <a href="{{ route('exams.index') }}" class="btn btn-outline-primary">Mở đề thi thử</a>
    </div>
</x-app-layout>
