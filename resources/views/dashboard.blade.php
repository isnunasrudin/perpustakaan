@php
    $user = auth()->user();

    $milestones = [
        ['code' => 'M0', 'name' => 'Fondasi aplikasi', 'status' => 'selesai'],
        ['code' => 'M1', 'name' => 'Master data buku & anggota', 'status' => 'berikutnya'],
        ['code' => 'M2', 'name' => 'Sirkulasi & denda', 'status' => 'menunggu'],
        ['code' => 'M3', 'name' => 'Dashboard & laporan', 'status' => 'menunggu'],
        ['code' => 'M4', 'name' => 'Cetak kartu & katalog publik', 'status' => 'menunggu'],
        ['code' => 'M5', 'name' => 'Penyempurnaan', 'status' => 'menunggu'],
        ['code' => 'M6', 'name' => 'Deployment', 'status' => 'menunggu'],
    ];

    $badges = [
        'selesai' => ['variant' => 'success', 'text' => 'Selesai'],
        'berikutnya' => ['variant' => 'info', 'text' => 'Berikutnya'],
        'menunggu' => ['variant' => 'neutral', 'text' => 'Menunggu'],
    ];
@endphp

<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        {{-- Sambutan --}}
        <section class="overflow-hidden rounded-2xl bg-brand-900 p-6 text-brand-100 shadow-sm sm:p-8">
            <p class="text-sm text-brand-300">{{ formatTanggal(now()) }}</p>
            <h2 class="mt-1 text-xl font-semibold text-white sm:text-2xl">
                Selamat datang, {{ $user->name }}
            </h2>
            <p class="mt-2 max-w-2xl text-sm text-brand-200">
                Anda masuk sebagai {{ $user->role->label() }}. Fondasi aplikasi sudah siap —
                statistik dan menu akan terisi seiring modul berikutnya dikerjakan.
            </p>
        </section>

        {{-- Statistik --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $stat)
                @if ($stat['href'])
                    <a href="{{ $stat['href'] }}"
                       class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-300 hover:shadow">
                @else
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                @endif
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <span class="flex size-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-ui.icon :name="$stat['icon']" class="size-5" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                        {{ $stat['value'] === null ? '—' : number_format($stat['value'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">{{ $stat['hint'] }}</p>
                @if ($stat['href'])
                    </a>
                @else
                    </div>
                @endif
            @endforeach
        </section>

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Status pengembangan --}}
            <x-ui.card title="Status pengembangan" description="Rencana kerja mengikuti plan.md" class="lg:col-span-3">
                <ol class="divide-y divide-slate-100">
                    @foreach ($milestones as $milestone)
                        <li class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                            <span class="w-8 shrink-0 text-xs font-semibold text-slate-400">{{ $milestone['code'] }}</span>
                            <span class="flex-1 text-sm text-slate-700">{{ $milestone['name'] }}</span>
                            <x-ui.badge :variant="$badges[$milestone['status']]['variant']">
                                {{ $badges[$milestone['status']]['text'] }}
                            </x-ui.badge>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>

            <div class="space-y-6 lg:col-span-2">
                {{-- Akun --}}
                <x-ui.card title="Akun Anda">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Nama</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $user->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Nama pengguna</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $user->username }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Peran</dt>
                            <dd class="text-right"><x-ui.badge variant="info">{{ $user->role->label() }}</x-ui.badge></dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Login terakhir</dt>
                            <dd class="text-right font-medium text-slate-900">{{ formatTanggal($user->last_login_at, 'datetime') }}</dd>
                        </div>
                    </dl>
                </x-ui.card>

                {{-- Langkah berikutnya --}}
                <x-ui.card title="Langkah berikutnya">
                    <ul class="space-y-2 text-sm text-slate-600">
                        <li class="flex gap-2">
                            <span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span>
                            Konfirmasi aturan pinjam &amp; denda sebelum M2.
                        </li>
                        <li class="flex gap-2">
                            <span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span>
                            Siapkan daftar jurusan, kelas, dan kategori DDC.
                        </li>
                        <li class="flex gap-2">
                            <span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span>
                            Ganti kata sandi bawaan akun administrator.
                        </li>
                    </ul>
                </x-ui.card>
            </div>
        </div>
    </div>
</x-layouts.app>
