<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
    @if (auth()->user()?->tenant_id !== null)
        <x-tornillo />
    @endif
</x-layouts::app.sidebar>
