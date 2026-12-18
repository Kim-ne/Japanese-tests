@props(['name', 'show' => false])

<dialog class="rounded border-0 shadow w-100 auth-panel"
        aria-labelledby="{{ $name }}-title"
        x-data
        x-init="@if ($show) $el.showModal() @endif"
        x-on:open-modal.window="if ($event.detail === @js($name)) $el.showModal()"
        x-on:close.stop="$el.close()">
    {{ $slot }}
</dialog>
