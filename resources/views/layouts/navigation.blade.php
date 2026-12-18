<nav class="navbar bg-body border-bottom" aria-label="Điều hướng chính">
    <div class="container gap-3">
        <a class="navbar-brand mb-0" href="{{ route('dashboard') }}">JP</a>

        <div class="d-flex flex-wrap align-items-center gap-3">
            <a class="link-body-emphasis" href="{{ route('profile.edit') }}">{{ __('Profile') }}</a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Log Out') }}</button>
            </form>
        </div>
    </div>
</nav>
