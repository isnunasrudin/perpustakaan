@props(['title' => null])

@php
    $appName = setting('app.name', config('app.name'));
    $schoolName = setting('app.school', 'SMKN 1 Pogalan');
    $academicYear = setting('app.academic_year', date('Y').'/'.((int) date('Y') + 1));
    $user = auth()->user();

    $nav = collect([
        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
        ['route' => 'books.index', 'label' => 'Buku', 'icon' => 'book'],
        ['route' => 'categories.index', 'label' => 'Kategori', 'icon' => 'tag'],
        ['route' => 'majors.index', 'label' => 'Jurusan', 'icon' => 'building'],
        ['route' => 'classrooms.index', 'label' => 'Kelas', 'icon' => 'grid'],
        ['route' => 'members.index', 'label' => 'Anggota', 'icon' => 'users'],
        ['route' => 'circulation.index', 'label' => 'Sirkulasi', 'icon' => 'swap'],
        ['route' => 'loans.index', 'label' => 'Pinjaman', 'icon' => 'list'],
        ['route' => 'fines.index', 'label' => 'Denda', 'icon' => 'cash'],
        ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => 'chart'],
        ['route' => 'settings.index', 'label' => 'Pengaturan', 'icon' => 'cog', 'roles' => ['admin']],
    ])
        ->filter(fn (array $item): bool => Route::has($item['route']))
        ->filter(fn (array $item): bool => empty($item['roles']) || in_array($user?->role->value, $item['roles'], true))
        ->values();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' — ' : '' }}{{ $appName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
<div class="lg:flex">
    {{-- Lapisan gelap saat sidebar terbuka di layar kecil --}}
    <div data-vue="sidebar-overlay" class="contents">
        <div v-show="shell.open" v-cloak v-on:click="shell.open = false"
             class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>
    </div>

    {{-- Sidebar --}}
    <div data-vue="sidebar" class="contents">
        <aside v-cloak
               v-bind:class="shell.open ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-brand-900 text-brand-100 transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="flex items-center gap-3 px-5 py-5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white/10 text-sm font-bold text-white ring-1 ring-white/20">
                    SIP
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ $appName }}</p>
                    <p class="truncate text-xs text-brand-300">{{ $schoolName }}</p>
                </div>
                <button type="button" v-on:click="shell.open = false"
                        class="ml-auto rounded p-1 text-brand-200 hover:bg-white/10 hover:text-white lg:hidden"
                        aria-label="Tutup menu">
                    <x-ui.icon name="close" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-6" aria-label="Navigasi utama">
                @foreach ($nav as $item)
                    @php
                        $prefix = str_contains($item['route'], '.') ? explode('.', $item['route'])[0].'.*' : $item['route'];
                        $isActive = request()->routeIs($prefix);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       @class([
                           'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                           'bg-white/10 text-white shadow-sm' => $isActive,
                           'text-brand-200 hover:bg-white/5 hover:text-white' => ! $isActive,
                       ])
                       @if ($isActive) aria-current="page" @endif>
                        <x-ui.icon :name="$item['icon']" class="size-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-white/10 px-5 py-4 text-xs text-brand-300">
                <p>Tahun ajaran</p>
                <p class="font-medium text-brand-100">{{ $academicYear }}</p>
            </div>
        </aside>
    </div>

    {{-- Area konten --}}
    <div class="flex min-h-screen w-full flex-col lg:min-w-0">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div data-vue="topbar" class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" v-on:click="shell.open = true"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                    <x-ui.icon name="menu" />
                </button>

                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-base font-semibold text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                </div>

                @if ($user)
                    <div class="relative">
                        <button type="button" ref="toggle" v-on:click="toggle()"
                                v-bind:aria-expanded="open ? 'true' : 'false'"
                                class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-left hover:bg-slate-100">
                            <span class="flex size-9 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800">
                                {{ $user->initials() }}
                            </span>
                            <span class="hidden min-w-0 sm:block">
                                <span class="block truncate text-sm font-medium text-slate-900">{{ $user->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $user->role->label() }}</span>
                            </span>
                            <x-ui.icon name="chevron-down" class="size-4 text-slate-400" />
                        </button>

                        <div ref="menu" v-show="open" v-cloak
                             class="absolute right-0 z-30 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $user->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $user->username }}</p>
                                <div class="mt-2"><x-ui.badge variant="info">{{ $user->role->label() }}</x-ui.badge></div>
                            </div>
                            <a href="{{ route('profile.edit') }}"
                               class="flex items-center gap-2 border-t border-slate-100 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                                Profil &amp; kata sandi
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-slate-700 hover:bg-slate-50">
                                    <x-ui.icon name="logout" class="size-4 text-slate-400" />
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <x-ui.alert variant="success" class="mb-5">{{ session('status') }}</x-ui.alert>
            @endif

            @if ($errors->any())
                <x-ui.alert variant="danger" class="mb-5">
                    <p class="font-medium">Periksa kembali isian Anda:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 px-4 py-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
            {{ $appName }} &middot; {{ $schoolName }}
        </footer>
    </div>
</div>

@stack('scripts')
</body>
</html>
