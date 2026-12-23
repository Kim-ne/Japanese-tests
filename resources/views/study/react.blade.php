<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ôn tập JLPT · JP</title>
    @viteReactRefresh
    @vite('resources/js/study.jsx')
    <noscript>@vite('resources/css/app.css')</noscript>
    @inertiaHead
</head>
<body>
    @inertia

    <noscript>
        @php(request()->attributes->set('studyReactFallback', true))
        @include('layouts.navigation')
        @include($studyFallbackView, $studyFallbackData)
        @php(request()->attributes->remove('studyReactFallback'))
    </noscript>
</body>
</html>
