<x-layouts.auth title="Masuk" heading="Masuk ke akun Anda"
                description="Gunakan nama pengguna, NIS, atau NIP yang terdaftar di perpustakaan.">
    @if (session('status'))
        <x-ui.alert variant="success" class="mb-5">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <x-ui.input name="username" label="Nama pengguna / NIS / NIP" :value="old('username')"
                    required autofocus autocomplete="username" placeholder="cth. admin atau 0051234567" />

        <x-ui.input name="password" type="password" label="Kata sandi"
                    required autocomplete="current-password" placeholder="••••••••" />

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                   class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
            Ingat saya di perangkat ini
        </label>

        <x-ui.button type="submit" size="lg" class="w-full">Masuk</x-ui.button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
        Lupa kata sandi? Hubungi petugas perpustakaan untuk melakukan reset.
    </p>
</x-layouts.auth>
