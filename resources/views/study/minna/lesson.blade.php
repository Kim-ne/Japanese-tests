<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn ôn tập" class="mb-2">
            <a href="{{ route('study.levels.index') }}">Ôn tập JLPT</a>
            <span aria-hidden="true"> / </span>
            <a href="{{ route($routePrefix.'.index') }}">{{ $courseTitle }}</a>
        </nav>
        <h1 class="h3 mb-0">Bài {{ $lesson->number }}. {{ $lesson->title }}</h1>
    </x-slot>

    <nav class="nav nav-tabs mb-4" aria-label="Các phần của bài {{ $lesson->number }}">
        @foreach ($tabs as $key => $title)
            <a @class(['nav-link', 'active' => $tab === $key])
               href="{{ route($routePrefix.'.show', [$lesson->number, $key]) }}"
               @if ($tab === $key) aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    </nav>

    @include('study.minna.navigation', ['navigationLabel' => 'Chuyển bài ở đầu trang'])

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="d-flex justify-content-end mb-3">
        @if ($somatomeUrl)
        <p><a href="{{ $somatomeUrl }}">Mở Từ vựng Sōmatome N3</a></p>
    @endif

    @auth
            <form action="{{ route($routePrefix.'.complete', [$lesson->number, $tab]) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm {{ $lesson->is_completed ? 'btn-outline-success' : 'btn-outline-primary' }}" aria-pressed="{{ $lesson->is_completed ? 'true' : 'false' }}">
                    {{ $lesson->is_completed ? 'Đã học · Bỏ đánh dấu' : 'Đánh dấu đã học phần này' }}
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary">Đăng nhập để lưu tiến độ</a>
        @endauth
    </div>

    @include('study.sections.'.$tab)

    @include('study.minna.navigation', ['navigationLabel' => 'Chuyển bài ở cuối trang'])
</x-app-layout>
