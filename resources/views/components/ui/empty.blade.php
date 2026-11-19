@props([
    'title' => 'Belum ada data',
    'description' => null,
])

<div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center">
    <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        <x-ui.icon name="list" class="size-6" />
    </div>

    <p class="text-sm font-medium text-slate-700">{{ $title }}</p>

    @if ($description)
        <p class="max-w-sm text-sm text-slate-500">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-2">{{ $action }}</div>
    @endisset
</div>
