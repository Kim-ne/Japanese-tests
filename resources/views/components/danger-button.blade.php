<button {{ $attributes->class('btn btn-danger')->merge(['type' => 'submit']) }}>
    {{ $slot }}
</button>
