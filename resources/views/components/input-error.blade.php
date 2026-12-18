@props(['messages'])

@if ($messages)
    <ul {{ $attributes->class('small text-danger list-unstyled mb-0') }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
