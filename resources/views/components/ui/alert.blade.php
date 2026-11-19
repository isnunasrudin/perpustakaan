@props([
    'variant' => 'info',
    'dismissible' => true,
])

@php
    $variants = [
        'info' => 'border-brand-200 bg-brand-50 text-brand-900',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'danger' => 'border-rose-200 bg-rose-50 text-rose-900',
    ];
@endphp

<div @if ($dismissible) data-vue="alert" @endif>
    <div
        @if ($dismissible)
            v-show="visible"
            v-cloak
        @endif
        role="status"
        {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm '.($variants[$variant] ?? $variants['info'])]) }}
    >
        <div class="min-w-0 flex-1">{{ $slot }}</div>

        @if ($dismissible)
            <button type="button" v-on:click="visible = false"
                    class="shrink-0 rounded p-0.5 opacity-60 transition hover:opacity-100"
                    aria-label="Tutup pemberitahuan">
                <x-ui.icon name="close" class="size-4" />
            </button>
        @endif
    </div>
</div>
