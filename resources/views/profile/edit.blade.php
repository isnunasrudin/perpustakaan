@php
    $user = $user ?? auth()->user();
@endphp

<x-layouts.app title="Profil">
    <x-ui.page-header title="Profil" description="Data akun Anda dan pengaturan kata sandi." />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Informasi akun">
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
                    <dt class="text-slate-500">NIS / NIP</dt>
                    <dd class="text-right font-medium text-slate-900">{{ $user->nis_nip ?: '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Peran</dt>
                    <dd class="text-right"><x-ui.badge variant="info">{{ $user->role->label() }}</x-ui.badge></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Kelas / Unit</dt>
                    <dd class="text-right font-medium text-slate-900">
                        {{ $user->classroom?->name ?? $user->major?->code ?? '—' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Login terakhir</dt>
                    <dd class="text-right font-medium text-slate-900">{{ formatTanggal($user->last_login_at, 'datetime') }}</dd>
                </div>
            </dl>

            <p class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-500">
                Perubahan nama, kelas, atau peran dilakukan oleh petugas perpustakaan.
            </p>
        </x-ui.card>

        <x-ui.card title="Ubah kata sandi" class="lg:col-span-2">
            @if ($user->must_change_password)
                <x-ui.alert variant="warning" :dismissible="false" class="mb-5">
                    Anda masih memakai kata sandi awal. Ganti sekarang agar akun aman dan dapat memakai aplikasi.
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('profile.update') }}" class="max-w-md space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input name="current_password" type="password" label="Kata sandi saat ini"
                            required autocomplete="current-password" />

                <x-ui.input name="password" type="password" label="Kata sandi baru" required
                            autocomplete="new-password" minlength="8"
                            hint="Minimal 8 karakter." />

                <x-ui.input name="password_confirmation" type="password" label="Ulangi kata sandi baru"
                            required autocomplete="new-password" />

                <div class="flex justify-end">
                    <x-ui.button type="submit">Simpan kata sandi</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
