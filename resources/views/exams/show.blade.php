<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('exams.index') }}" class="d-inline-block mb-2">Thi thử JLPT</a>
        <h1 class="h3 mb-0">{{ $exam->title }}</h1>
    </x-slot>

    <div class="card card-body account-panel">
        @if ($exam->description)
            <p>{{ $exam->description }}</p>
        @endif

        @if ($sections->isNotEmpty())
            <ol class="list-group list-group-numbered mb-3">
                @foreach ($sections as $section)
                    <li class="list-group-item">{{ $section->name }} · {{ $section->duration_min }} phút</li>
                @endforeach
            </ol>

            @auth
                <form method="POST" action="{{ route('exams.start', $exam) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Bắt đầu hoặc tiếp tục làm bài</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary align-self-start">Đăng nhập để làm bài</a>
            @endauth
        @else
            <p class="mb-0">Đề này chưa có câu hỏi.</p>
        @endif
    </div>
</x-app-layout>
