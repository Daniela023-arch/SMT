@props(['alt' => 'MULTIVERSE'])

<span role="img" aria-label="{{ $alt }}" {{ $attributes->class('inline-flex items-center gap-1.5') }}>
    <x-app-logo-icon class="size-8 shrink-0" />
    <span aria-hidden="true" class="text-base leading-none font-extrabold tracking-tight text-slate-900 dark:text-white">MULTIVERSE</span>
</span>
