<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-0">Lịch sử thi thử</h1>
    </x-slot>

    @if ($attempts->isEmpty())
        <p>Bạn chưa làm đề thi thử nào.</p>
        <a href="{{ route('exams.index') }}" class="btn btn-primary">Chọn đề thi thử</a>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Ngày làm</th>
                            <th scope="col">Đề thi</th>
                            <th scope="col">Điểm quy đổi</th>
                            <th scope="col">Kết quả</th>
                            <th scope="col"><span class="visually-hidden">Thao tác</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attempts as $attempt)
                            @php($inProgress = $attempt->status === \App\Enums\ExamAttemptStatus::InProgress)
                            <tr>
                                <td class="text-nowrap"><x-attempts.date :date="$attempt->started_at" /></td>
                                <th scope="row">
                                    {{ $attempt->exam->title }}
                                    <span class="small text-body-secondary d-block">{{ $attempt->exam->template->level->code }}</span>
                                </th>
                                <td class="text-nowrap">
                                    @if ($attempt->total_score !== null && $attempt->groupScores->isNotEmpty())
                                        {{ $attempt->total_score }} / {{ $attempt->groupScores->sum('scoreGroup.max_score') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($inProgress)
                                        Đang làm
                                    @elseif ($attempt->passed === null)
                                        Chưa đủ nhóm điểm
                                    @else
                                        {{ $attempt->passed ? 'Đỗ' : 'Trượt' }}
                                    @endif
                                    @if ($attempt->status === \App\Enums\ExamAttemptStatus::AutoSubmitted)
                                        <span class="d-block small text-body-secondary">Tự nộp do hết giờ</span>
                                    @endif
                                </td>
                                <td>
                                    @if (! $inProgress)
                                        <a href="{{ route('attempts.show', $attempt) }}" class="btn btn-outline-primary btn-sm text-nowrap">Xem kết quả</a>
                                    @elseif ($attempt->activeSection)
                                        <a href="{{ route('attempts.sections.show', [$attempt, $attempt->activeSection->section_id]) }}" class="btn btn-outline-primary btn-sm text-nowrap">Tiếp tục</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $attempts->links('pagination::bootstrap-5') }}</div>
    @endif
</x-app-layout>
