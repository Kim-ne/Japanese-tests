<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-0">{{ auth()->check() ? 'Trang cá nhân' : 'Ôn tập và thi thử JLPT' }}</h1>
    </x-slot>

    @auth
        <p class="mb-0">Xin chào, {{ auth()->user()->name }}.</p>
    @else
        <p class="mb-0">Bạn đang truy cập với tư cách khách.</p>
    @endauth
    <a href="{{ route('study.levels.index') }}" class="btn btn-primary mt-3">Mở bài ôn tập</a>
</x-app-layout>
