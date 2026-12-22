<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn ôn tập" class="mb-2">
            <a href="{{ route('study.levels.index') }}">Ôn tập JLPT</a>
            <span aria-hidden="true"> / </span>
            <a href="{{ route('study.levels.show', $book->level) }}">{{ $book->level->code }}</a>
        </nav>
        <h1 class="h3 mb-0">{{ $book->title }}</h1>
    </x-slot>

    @auth
        @if ($book->lessons_count > 0)
            <div class="card card-body mb-4">
                <x-study.progress :item="$book" />
            </div>
        @endif
    @endauth

    @if ($book->lessons->isNotEmpty())
        <div class="list-group">
            @foreach ($book->lessons as $lesson)
                <a href="{{ route('study.lessons.show', $lesson) }}" class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <span><strong>Bài {{ $lesson->number }}.</strong> {{ $lesson->title }}</span>
                    @auth
                        <span class="badge {{ $lesson->is_completed ? 'text-bg-success' : 'text-bg-light' }}">
                            {{ $lesson->is_completed ? 'Đã học' : 'Chưa học' }}
                        </span>
                    @endauth
                </a>
            @endforeach
        </div>
    @else
        <p class="text-body-secondary">Sách này chưa có bài ôn tập.</p>
    @endif
</x-app-layout>
