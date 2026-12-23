<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-1">{{ $attemptSection->section->name }}</h1>
        <p class="mb-0 text-body-secondary">{{ $attempt->exam->title }}</p>
    </x-slot>

    <div x-data="examAttempt(@js($attemptSection->expires_at->toIso8601String()), @js($serverNow->toIso8601String()), @js(max(0, config('jlpt.grace_seconds'))), @js(route('attempts.answers.store', $attempt)), @js(csrf_token()))">
        <noscript><p class="alert alert-warning">Bật JavaScript để lưu đáp án và nộp bài tự động.</p></noscript>
        <div class="sticky-top card card-body mb-3">
            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center">
                <div>
                    <span>Thời gian còn lại</span>
                    <strong class="fs-5 font-monospace ms-2" x-text="clock" aria-label="Thời gian còn lại"></strong>
                </div>
                <div role="status" class="small">
                    <span x-cloak x-show="saving">Đang lưu đáp án…</span>
                    <span x-cloak x-show="saved && !expired" class="text-success">Đã lưu đáp án</span>
                    <span x-cloak x-show="expired">Hết giờ. Đang nộp phần thi…</span>
                    <button x-cloak x-show="failed && !expired" type="button" class="btn btn-sm btn-outline-danger" x-on:click="save()">Lưu lại đáp án</button>
                </div>
            </div>
        </div>

        @if ($attemptSection->section->has_audio)
            <p class="text-body-secondary">Bạn có thể phát lại hoặc tua đoạn nghe. Đồng hồ vẫn chạy khi tạm dừng.</p>
        @endif

        @foreach ($questions as $part)
            <section class="mb-4">
                <h2 class="h5 mb-3">Mondai {{ $part->first()['part']['number'] }}. {{ $part->first()['part']['instruction'] }}</h2>

                @foreach ($part->groupBy(fn ($question) => $question['passage']['id'] ?? 0) as $passageQuestions)
                    @if ($passage = $passageQuestions->first()['passage'])
                        @if ($passage['content'])
                            <p lang="ja" class="alert alert-secondary">{!! nl2br(e($passage['content']), false) !!}</p>
                        @endif
                        @if ($attemptSection->section->has_audio && $passage['has_audio'])
                            <x-attempts.audio :url="route('attempts.sections.audio', [$attempt, $attemptSection->section_id, 'passage', $passage['id']])" label="Audio dùng chung cho nhóm câu" />
                        @endif
                    @endif

                    @foreach ($passageQuestions as $question)
                        <fieldset class="card card-body mb-3" disabled x-bind:disabled="expired || submitting">
                            <legend class="h6 mb-2" lang="ja">{{ $question['content'] }}</legend>
                            @if ($attemptSection->section->has_audio && $question['has_audio'])
                                <x-attempts.audio :url="route('attempts.sections.audio', [$attempt, $attemptSection->section_id, 'question', $question['id']])" label="Audio của câu hỏi" />
                            @endif
                            @foreach ($question['options'] as $option)
                                <label class="form-check mb-1" lang="ja">
                                    <input class="form-check-input" type="radio" name="question-{{ $question['id'] }}" value="{{ $option['id'] }}"
                                        @checked(($selectedOptions[$question['id']] ?? null) === $option['id'])
                                        x-on:change="choose({{ $question['id'] }}, {{ $option['id'] }})">
                                    <span class="form-check-label">{{ $option['label'] }}. {{ $option['content'] }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                @endforeach
            </section>
        @endforeach

        <form method="POST" action="{{ route('attempts.sections.submit', [$attempt, $attemptSection->section_id]) }}" x-ref="submitForm" x-on:submit.prevent="submit()">
            @csrf
            <button class="btn btn-primary" type="submit" disabled x-bind:disabled="saving || failed || expired || submitting">Nộp phần thi</button>
        </form>
    </div>
</x-app-layout>
