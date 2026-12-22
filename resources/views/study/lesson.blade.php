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
            <h1 class="h3 mb-0">Bài {{ $lesson->number }}. {{ $lesson->title }}</h1>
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

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($lesson->grammarPoints->isNotEmpty())
        <section class="mb-4" aria-labelledby="grammar-title">
            <h2 id="grammar-title" class="h5 mb-3">Ngữ pháp</h2>
            <div class="d-grid gap-3">
                @foreach ($lesson->grammarPoints as $point)
                    <article class="card card-body">
                        <h3 class="h5" lang="ja">{{ $point->pattern }}</h3>
                        <p class="mb-2">{{ $point->meaning_vi }}</p>
                        @if ($point->connection)
                            <p class="small mb-2"><strong>Cách kết hợp</strong> {{ $point->connection }}</p>
                        @endif
                        @if ($point->note)
                            <p class="small text-body-secondary mb-2">{{ $point->note }}</p>
                        @endif
                        @if ($point->grammarExamples->isNotEmpty())
                            <ul class="list-group list-group-flush mt-2">
                                @foreach ($point->grammarExamples as $example)
                                    <li class="list-group-item px-0">
                                        <p lang="ja" class="fw-semibold mb-1">{{ $example->jp_text }}</p>
                                        @if ($example->reading)
                                            <p lang="ja" class="text-body-secondary small mb-1">{{ $example->reading }}</p>
                                        @endif
                                        <p class="mb-0">{{ $example->meaning_vi }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($lesson->vocabularies->isNotEmpty())
        @php($hasPartsOfSpeech = $lesson->vocabularies->contains(fn ($word) => filled($word->part_of_speech)))
        <section class="mb-4" aria-labelledby="vocabulary-title">
            <h2 id="vocabulary-title" class="h5 mb-3">Từ vựng</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Từ</th>
                            <th scope="col">Nghĩa</th>
                            @if ($hasPartsOfSpeech)
                                <th scope="col">Từ loại</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lesson->vocabularies as $word)
                            <tr>
                                <td lang="ja"><ruby>{{ $word->word }}<rt>{{ $word->reading }}</rt></ruby></td>
                                <td>{{ $word->meaning_vi }}</td>
                                @if ($hasPartsOfSpeech)
                                    <td>{{ $word->part_of_speech ?? '—' }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($lesson->kanjis->isNotEmpty())
        <section aria-labelledby="kanji-title">
            <h2 id="kanji-title" class="h5 mb-3">Hán tự</h2>
            <div class="row row-cols-1 row-cols-md-2 g-3">
                @foreach ($lesson->kanjis as $kanji)
                    <div class="col">
                        <article class="card card-body h-100">
                            <h3 class="display-6" lang="ja">{{ $kanji->character }}</h3>
                            <p class="mb-2">
                                {{ $kanji->meaning_vi }}
                                @if ($kanji->han_viet)
                                    <span class="text-body-secondary">({{ $kanji->han_viet }})</span>
                                @endif
                                @if ($kanji->stroke_count)
                                    <span class="text-body-secondary">· {{ $kanji->stroke_count }} nét</span>
                                @endif
                            </p>
                            <dl class="row mb-2">
                                <dt class="col-sm-4">Âm On</dt>
                                <dd class="col-sm-8" lang="ja">{{ $kanji->on_readings->pluck('reading')->join('、') ?: '—' }}</dd>
                                <dt class="col-sm-4">Âm Kun</dt>
                                <dd class="col-sm-8" lang="ja">{{ $kanji->kun_readings->pluck('reading')->join('、') ?: '—' }}</dd>
                            </dl>
                            @if ($kanji->words->isNotEmpty())
                                <ul class="list-unstyled mb-0">
                                    @foreach ($kanji->words as $word)
                                        <li class="mb-1"><ruby lang="ja">{{ $word->word }}<rt>{{ $word->reading }}</rt></ruby> · {{ $word->meaning_vi }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($lesson->grammarPoints->isEmpty() && $lesson->vocabularies->isEmpty() && $lesson->kanjis->isEmpty())
        <p class="text-body-secondary">Bài này chưa có nội dung ôn tập.</p>
    @endif
</x-app-layout>
