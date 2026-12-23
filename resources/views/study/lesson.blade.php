<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn ôn tập" class="mb-2">
            <a href="{{ route('study.levels.index') }}">Ôn tập JLPT</a>
            <span aria-hidden="true"> / </span>
            <a href="{{ route('study.levels.show', $lesson->book->level) }}">{{ $lesson->book->level->code }}</a>
            <span aria-hidden="true"> / </span>
            <a href="{{ route('study.books.show', $lesson->book) }}">{{ $lesson->book->title }}</a>
        </nav>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <h1 class="h3 mb-0">{{ $label ?? 'Bài '.$lesson->number }}. {{ $lesson->title }}</h1>
            @auth
                <form action="{{ route('study.lessons.complete', $lesson) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn {{ $lesson->is_completed ? 'btn-outline-success' : 'btn-primary' }}" aria-pressed="{{ $lesson->is_completed ? 'true' : 'false' }}">
                        {{ $lesson->is_completed ? 'Đã học · Bỏ đánh dấu' : 'Đánh dấu đã học' }}
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-primary">Đăng nhập để lưu tiến độ</a>
            @endauth
        </div>
    </x-slot>

    @if ($minnaCompanions->isNotEmpty())
        <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Các phần khác của bài {{ $lesson->number }}">
            <a class="btn btn-primary btn-sm" href="{{ $unifiedLesson }}">Mở bài học chung</a>
            @foreach ($minnaCompanions as $companion)
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('study.lessons.show', $companion) }}">
                    {{ match ($companion->book->skill) {
                        \App\Enums\BookSkill::Vocab => 'Từ vựng',
                        \App\Enums\BookSkill::Grammar => 'Ngữ pháp',
                        \App\Enums\BookSkill::Kanji => 'Hán tự',
                        default => $companion->book->title,
                    } }}
                </a>
            @endforeach
        </nav>
    @endif

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @include('study.sections.grammar')
    @include('study.sections.vocab')
    @include('study.sections.kanji')

    @if ($lesson->grammarPoints->isEmpty() && $lesson->vocabularies->isEmpty() && $lesson->kanjis->isEmpty())
        <p class="text-body-secondary">Bài này chưa có nội dung ôn tập.</p>
    @endif
</x-app-layout>
