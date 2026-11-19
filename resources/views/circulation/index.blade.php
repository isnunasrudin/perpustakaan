<x-layouts.app title="Meja sirkulasi">
    <x-ui.page-header title="Meja sirkulasi"
                      description="Scan barcode atau ketik langsung pada kolom di bawah — hasil muncul otomatis tanpa menekan tombol cari." />

    <div x-data="circulationLookup({ member: @js($memberQuery), code: @js($codeQuery) })"
         data-lookup-url="{{ route('circulation.lookup') }}"
         data-index-url="{{ route('circulation.index') }}"
         class="space-y-5">

        <div class="grid gap-5 md:grid-cols-2">
            <x-ui.card title="Anggota" description="Nama, username, atau NIS/NIP">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-ui.icon name="search" class="size-4" />
                    </span>

                    <input x-model="member"
                           x-ref="member"
                           @keydown.enter.prevent="submitNow()"
                           type="text"
                           autocomplete="off"
                           spellcheck="false"
                           placeholder="cth. siswa1 atau 0051234567"
                           aria-label="Cari anggota"
                           class="block w-full rounded-lg border border-slate-300 py-2 pr-10 pl-9 text-sm text-slate-900 shadow-sm outline-none placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">

                    <button type="button"
                            x-show="member !== ''" x-cloak @click="member = ''; $refs.member.focus()"
                            class="absolute inset-y-0 right-2 my-auto flex size-6 items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Bersihkan pencarian anggota">
                        <x-ui.icon name="close" class="size-4" />
                    </button>
                </div>

                <p class="mt-2 text-xs text-slate-400">
                    Tekan Enter untuk langsung mencari, atau berhenti mengetik — hasil muncul sendiri.
                </p>
            </x-ui.card>

            <x-ui.card title="Eksemplar" description="Kode inventaris pada label buku">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-ui.icon name="book" class="size-4" />
                    </span>

                    <input x-model="code"
                           x-ref="code"
                           @keydown.enter.prevent="submitNow()"
                           type="text"
                           autocomplete="off"
                           autocapitalize="characters"
                           spellcheck="false"
                           autofocus
                           placeholder="cth. FKS-2026-0001"
                           aria-label="Cari eksemplar"
                           class="block w-full rounded-lg border border-slate-300 py-2 pr-10 pl-9 font-mono text-sm uppercase text-slate-900 shadow-sm outline-none placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">

                    <button type="button"
                            x-show="code !== ''" x-cloak @click="code = ''; $refs.code.focus()"
                            class="absolute inset-y-0 right-2 my-auto flex size-6 items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Bersihkan pencarian eksemplar">
                        <x-ui.icon name="close" class="size-4" />
                    </button>
                </div>

                <p class="mt-2 text-xs text-slate-400">
                    Kolom ini otomatis aktif saat halaman dibuka, jadi hasil scan langsung terbaca.
                </p>
            </x-ui.card>
        </div>

        <div class="relative">
            <div x-show="loading" x-cloak
                 class="absolute -top-3 right-0 z-10 flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-500 shadow-sm ring-1 ring-slate-200">
                <span class="size-1.5 animate-pulse rounded-full bg-brand-500"></span>
                Mencari…
            </div>

            <div x-ref="panels"
                 x-bind:class="loading ? 'opacity-60' : ''"
                 class="space-y-5 transition-opacity"
                 aria-live="polite">
                @include('circulation._panels')
            </div>
        </div>
    </div>
</x-layouts.app>
