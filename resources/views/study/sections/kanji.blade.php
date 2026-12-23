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
