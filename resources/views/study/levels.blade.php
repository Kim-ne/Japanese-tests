<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-0">Ôn tập JLPT</h1>
    </x-slot>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
        @forelse ($levels as $level)
            <div class="col">
                <article class="card h-100">
                    <div class="card-body">
                        <h2 class="h5">
                            <a class="link-body-emphasis" href="{{ route('study.levels.show', $level) }}">{{ $level->name }}</a>
                        </h2>
                        <p class="small text-body-secondary mb-3">
                            {{ $level->lessons_count > 0 ? $level->lessons_count.' bài ôn tập' : 'Chưa có bài ôn tập' }}
                        </p>
                        <x-study.progress :item="$level" />
                    </div>
                </article>
            </div>
        @empty
            <p class="text-body-secondary">Chưa có cấp độ ôn tập.</p>
        @endforelse
    </div>
</x-app-layout>
