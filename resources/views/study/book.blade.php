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

    @forelse (($weeks ?? collect([$lessons])) as $index => $days)
        @if ($weeks)
            <h2 class="h5 mt-4">Tuần {{ $index + 1 }}</h2>
        @endif
        @if ($days->isEmpty())
            <p class="text-body-secondary">Sách này chưa có bài ôn tập.</p>
        @else
            <div class="list-group">
                @foreach ($days as $lesson)
                    <a href="{{ $lesson['href'] }}" class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                        <span><strong>{{ $weeks ? 'Ngày '.(($lesson['number'] - 1) % 7 + 1) : 'Bài '.$lesson['number'] }}.</strong> {{ $lesson['title'] }}</span>
                        @auth
                            <span class="badge {{ $lesson['completed'] ? 'text-bg-success' : 'text-bg-light' }}">
                                {{ $lesson['completed'] ? 'Đã học' : 'Chưa học' }}
                            </span>
                        @endauth
                    </a>
                @endforeach
            </div>
        @endif
    @empty
        <p class="text-body-secondary">Sách này chưa có bài ôn tập.</p>
    @endforelse
</x-app-layout>
