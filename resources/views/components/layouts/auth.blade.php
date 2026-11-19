@props(['title' => null, 'heading' => null, 'description' => null])

@php
    $appName = setting('app.name', config('app.name'));
    $schoolName = setting('app.school', 'SMKN 1 Pogalan');
    $academicYear = setting('app.academic_year', date('Y').'/'.((int) date('Y') + 1));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' — ' : '' }}{{ $appName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Panel identitas --}}
    <aside class="relative hidden overflow-hidden bg-brand-900 px-12 py-12 text-brand-100 lg:flex lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-brand-700/40 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 size-96 rounded-full bg-brand-600/20 blur-3xl"></div>

        <div class="relative">
            <div class="flex size-12 items-center justify-center rounded-xl bg-white/10 text-sm font-bold text-white ring-1 ring-white/20">
                SIP
            </div>
            <h2 class="mt-6 text-2xl font-semibold text-white">Perpustakaan {{ $schoolName }}</h2>
            <p class="mt-2 max-w-sm text-sm text-brand-200">
                Sistem informasi pengelolaan koleksi, keanggotaan, dan sirkulasi peminjaman buku.
            </p>
        </div>

        <ul class="relative space-y-3 text-sm text-brand-200">
            <li class="flex items-center gap-2">
                <span class="size-1.5 rounded-full bg-brand-400"></span> Katalog dan inventaris koleksi
            </li>
            <li class="flex items-center gap-2">
                <span class="size-1.5 rounded-full bg-brand-400"></span> Peminjaman &amp; pengembalian cepat
            </li>
            <li class="flex items-center gap-2">
                <span class="size-1.5 rounded-full bg-brand-400"></span> Denda dan laporan otomatis
            </li>
        </ul>

        <p class="relative text-xs text-brand-300">Tahun ajaran {{ $academicYear }}</p>
    </aside>

    {{-- Area form --}}
    <main class="flex items-center justify-center px-4 py-10 sm:px-8">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="flex size-10 items-center justify-center rounded-lg bg-brand-900 text-xs font-bold text-white">
                    SIP
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-900">{{ $appName }}</p>
                    <p class="text-xs text-slate-500">{{ $schoolName }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                @if ($heading)
                    <h1 class="text-xl font-semibold tracking-tight text-slate-900">{{ $heading }}</h1>
                @endif
                @if ($description)
                    <p class="mt-1.5 text-sm text-slate-500">{{ $description }}</p>
                @endif

                <div class="{{ $heading ? 'mt-6' : '' }}">{{ $slot }}</div>
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} {{ $schoolName }}
            </p>
        </div>
    </main>
</div>
</body>
</html>
