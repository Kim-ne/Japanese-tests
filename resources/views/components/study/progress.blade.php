@props(['item'])

@auth
    @if ($item->lessons_count > 0)
        <div class="d-flex flex-wrap justify-content-between gap-2 small mb-2">
            <span>{{ $item->completed_lessons_count }} / {{ $item->lessons_count }} bài đã học</span>
            <strong>{{ $item->completion_percentage }}%</strong>
        </div>
        <div class="progress" role="progressbar" aria-label="Tiến độ học" aria-valuenow="{{ $item->completion_percentage }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width: {{ $item->completion_percentage }}%"></div>
        </div>
    @endif
@endauth
