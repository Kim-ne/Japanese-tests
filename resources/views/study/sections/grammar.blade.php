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
