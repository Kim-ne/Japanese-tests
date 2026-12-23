<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn thi thử" class="mb-2">
            <a href="{{ route('attempts.index') }}">Lịch sử thi</a>
            <span aria-hidden="true"> / </span>
            <a href="{{ route('attempts.show', $attempt) }}">Kết quả</a>
        </nav>
        <h1 class="h3 mb-1">Xem lại bài làm</h1>
        <p class="mb-0 text-body-secondary">{{ $attempt->exam->title }}</p>
    </x-slot>

    <nav aria-label="Lọc câu hỏi" class="nav nav-pills mb-3">
        <a class="nav-link {{ $onlyWrong ? 'active' : '' }}" @if ($onlyWrong) aria-current="page" @endif
            href="{{ route('attempts.review', [$attempt, 'filter' => 'wrong']) }}">Câu sai và bỏ trống</a>
        <a class="nav-link {{ ! $onlyWrong ? 'active' : '' }}" @if (! $onlyWrong) aria-current="page" @endif
            href="{{ route('attempts.review', [$attempt, 'filter' => 'all']) }}">Tất cả câu hỏi</a>
    </nav>

    <div class="d-grid gap-3">
        @forelse ($questions as $question)
            @php($answer = $question->answers->first())
            @php($selected = $answer?->option)
            @php($correctOption = $question->options->first())
            <article class="card card-body">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="small text-body-secondary">{{ $question->part->section->name }} · Mondai {{ $question->part->mondai_no }}</span>
                    @if ($answer?->is_correct)
                        <span class="badge text-bg-success">Đúng</span>
                    @elseif ($selected)
                        <span class="badge text-bg-danger">Sai</span>
                    @else
                        <span class="badge text-bg-secondary">Bỏ trống</span>
                    @endif
                </div>

                @if ($question->passage?->content)
                    <details class="mb-2">
                        <summary>Đoạn văn</summary>
                        <p lang="ja" class="mt-2 mb-0">{!! nl2br(e($question->passage->content), false) !!}</p>
                    </details>
                @endif

                <h2 lang="ja" class="h6">{{ $question->content }}</h2>
                <dl class="mb-0">
                    <dt>Đáp án bạn chọn</dt>
                    <dd>
                        @if ($selected)
                            <span lang="ja">{{ $selected->label }}. {{ $selected->content }}</span>
                        @else
                            Chưa chọn đáp án
                        @endif
                    </dd>
                    <dt>Đáp án đúng</dt>
                    <dd>
                        @if ($correctOption)
                            <span lang="ja">{{ $correctOption->label }}. {{ $correctOption->content }}</span>
                        @else
                            Chưa có dữ liệu đáp án
                        @endif
                    </dd>
                    @if ($question->explanation)
                        <dt>Giải thích</dt>
                        <dd class="mb-0">{{ $question->explanation }}</dd>
                    @endif
                </dl>
            </article>
        @empty
            <p class="mb-0">{{ $onlyWrong ? 'Bạn không có câu sai hoặc bỏ trống trong lần làm này.' : 'Lần làm này chưa có câu hỏi để xem lại.' }}</p>
        @endforelse
    </div>
</x-app-layout>
