<x-app-layout>
    <x-slot name="header">
        <h1 class="h3 mb-0">Trang cá nhân</h1>
    </x-slot>

    <p class="mb-0">Xin chào, {{ auth()->user()->name }}.</p>
</x-app-layout>
