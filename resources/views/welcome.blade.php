<x-guest-layout>
    <h1 class="h3 mb-4">Ôn tập và thi thử JLPT</h1>

    <div class="d-flex flex-wrap gap-2">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Trang cá nhân</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Log in') }}</a>
            <a href="{{ route('register') }}" class="btn btn-outline-primary">{{ __('Register') }}</a>
        @endauth
    </div>
</x-guest-layout>
