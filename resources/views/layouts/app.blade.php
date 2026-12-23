@if (request()->attributes->get('studyReactFallback'))
    <main class="container py-4">
        @isset($header)
            <header class="mb-4">{{ $header }}</header>
        @endisset
        {{ $slot }}
    </main>
@else
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;600;700&amp;display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
    @include('layouts.navigation')

    <main class="container py-4">
        @isset($header)
            <header class="mb-4">{{ $header }}</header>
        @endisset

        {{ $slot }}
    </main>
</body>
</html>
@endif
