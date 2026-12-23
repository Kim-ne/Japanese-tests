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
