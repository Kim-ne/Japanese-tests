<x-app-layout>
    <x-slot name="header">
        <nav aria-label="Đường dẫn thi thử" class="d-flex flex-wrap gap-3 mb-2">
            <a href="{{ route('attempts.index') }}">Lịch sử thi</a>
            <a href="{{ route('exams.show', $attempt->exam) }}">Về đề thi</a>
        </nav>
        <h1 class="h3 mb-1">Kết quả thi thử</h1>
        <p class="mb-0 text-body-secondary">{{ $attempt->exam->title }}</p>
    </x-slot>

    <div class="card card-body">
        @if ($attempt->submitted_at)
            <p class="small text-body-secondary">Đã nộp lúc <x-attempts.date :date="$attempt->submitted_at" /></p>
        @endif
        @if ($attempt->status === \App\Enums\ExamAttemptStatus::AutoSubmitted)
            <p class="text-body-secondary">Có phần thi tự nộp khi hết giờ.</p>
        @endif

        @if ($attempt->has_full_structure)
            <p class="h5">Tổng điểm {{ $attempt->total_score }} / {{ $attempt->exam->template->total_score }} · {{ $attempt->passed ? 'Đạt' : 'Chưa đạt' }}</p>
        @else
            <p>Đề mẫu thiếu nhóm điểm nên chưa thể kết luận đỗ hay trượt.</p>
        @endif

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nhóm điểm</th>
                        <th scope="col">Điểm thô</th>
                        <th scope="col">Điểm quy đổi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($attempt->groupScores as $score)
                        <tr>
                            <th scope="row">{{ $score->scoreGroup->name }}</th>
                            <td>{{ $score->earned_points }} / {{ $score->total_points }}</td>
                            <td>{{ $score->scaled_score }} / {{ $score->scoreGroup->max_score }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="small text-body-secondary mb-0">Điểm trên là mô phỏng gần đúng. JLPT thật quy đổi điểm theo độ khó của đề.</p>
    </div>

    <a href="{{ route('attempts.review', [$attempt, 'filter' => 'wrong']) }}" class="btn btn-primary mt-3">Xem lại câu sai</a>
</x-app-layout>
