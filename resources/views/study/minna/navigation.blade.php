@if ($previousLesson || $nextLesson)
    <nav class="d-flex flex-wrap gap-2 my-3" aria-label="{{ $navigationLabel }}">
        @if ($previousLesson)
            <a class="btn btn-outline-secondary" rel="prev"
               href="{{ route($routePrefix.'.show', [$previousLesson->number, $tab]) }}">
                <span aria-hidden="true">←</span> Bài trước
            </a>
        @endif

        @if ($nextLesson)
            <a class="btn btn-outline-primary ms-auto" rel="next"
               href="{{ route($routePrefix.'.show', [$nextLesson->number, $tab]) }}">
                Bài tiếp theo <span aria-hidden="true">→</span>
            </a>
        @endif
    </nav>
@endif
