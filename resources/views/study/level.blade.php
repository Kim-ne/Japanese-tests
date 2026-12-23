<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn ôn tập" class="mb-2">
            <a href="{{ route('study.levels.index') }}">Ôn tập JLPT</a>
        </nav>
        <h1 class="h3 mb-0">{{ $level->name }}</h1>
    </x-slot>

    @auth
        @if ($level->lessons_count > 0)
            <div class="card card-body mb-4">
                <x-study.progress :item="$level" />
            </div>
        @endif
    @endauth

    @if ($course)
        <div class="card card-body d-flex flex-row flex-wrap align-items-center gap-3 mb-4">
            <h2 class="h5 mb-0 me-auto">{{ $course['title'] }}</h2>
            <a class="btn btn-primary" href="{{ $course['href'] }}">Mở {{ $course['lessons_count'] }} bài học</a>
        </div>
    @endif

    @php
        $skillLabels = [
            'grammar' => 'Ngữ pháp',
            'vocab' => 'Từ vựng',
            'kanji' => 'Hán tự',
            'mixed' => 'Ngữ pháp, từ vựng và hán tự',
        ];
    @endphp

    @forelse ($books->groupBy(fn ($book) => $book->skill->value) as $skill => $skillBooks)
        <section class="mb-4">
            <h2 class="h5 mb-3">{{ $skillLabels[$skill] }}</h2>
            <div class="row row-cols-1 row-cols-md-2 g-3">
                @foreach ($skillBooks as $book)
                    <div class="col">
                        <article class="card card-body h-100">
                            <h3 class="h6">
                                <a href="{{ route('study.books.show', $book) }}">{{ $book->title }}</a>
                            </h3>
                            <p class="small text-body-secondary mb-3">{{ $book->lessons_count }} bài</p>
                            <x-study.progress :item="$book" />
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @empty
        <p class="text-body-secondary">Cấp độ này chưa có bài ôn tập.</p>
    @endforelse
</x-app-layout>
