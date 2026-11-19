@props([
    'label' => null,
    'name',
    'hint' => null,
])

@php
    $id = $attributes->get('id') ?? $name;
    $hasError = $errors->has($name);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except(['id', 'name'])->merge([
            'class' => 'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 '
                .($hasError ? 'border-rose-400' : 'border-slate-300'),
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($hint)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $id }}-error" class="text-sm text-rose-600">{{ $message }}</p>
    @enderror
</div>
