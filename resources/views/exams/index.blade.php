<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-0">Thi thử JLPT</h1>
    </x-slot>

    <div class="row row-cols-1 row-cols-md-2 g-3">
        @forelse ($exams->groupBy(fn ($exam) => $exam->template->level->code) as $level => $levelExams)
            <section class="col">
                <div class="card card-body">
                    <h2 class="h5 mb-3">{{ $level }}</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach ($levelExams as $exam)
                            <li class="mb-2"><a href="{{ route('exams.show', $exam) }}">{{ $exam->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @empty
            <p>Chưa có đề thi thử.</p>
        @endforelse
    </div>
</x-app-layout>
