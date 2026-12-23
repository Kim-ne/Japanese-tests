<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn ôn tập" class="mb-2">
            <a href="{{ route('study.levels.index') }}">Ôn tập JLPT</a>
        </nav>
        <h1 class="h3 mb-0">{{ $courseTitle }}</h1>
    </x-slot>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        @forelse ($lessons as $lesson)
            <div class="col">
                <a class="card card-body h-100 link-body-emphasis link-underline-opacity-0 link-underline-opacity-100-hover"
                   href="{{ route($routePrefix.'.show', $lesson->number) }}">
                    <span class="fw-semibold">Bài {{ $lesson->number }}.</span> {{ $lesson->title }}
                </a>
            </div>
        @empty
            <p class="text-body-secondary">Chưa có bài học {{ $courseTitle }}.</p>
        @endforelse
    </div>
</x-app-layout>
