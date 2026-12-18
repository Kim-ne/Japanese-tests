@props(['value'])

<label {{ $attributes->class('form-label mb-1') }}>{{ $value ?? $slot }}</label>
