<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Template HTML yang dimuat pada kunjungan pertama.
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Data yang selalu tersedia di setiap halaman.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => setting('app.name', config('app.name')),
                'school' => setting('app.school', 'SMKN 1 Pogalan'),
                'academicYear' => setting('app.academic_year', date('Y').'/'.((int) date('Y') + 1)),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'nis_nip' => $user->nis_nip,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'initials' => $user->initials(),
                    'classroom' => $user->classroom?->name,
                    'classroom_id' => $user->classroom?->id,
                    'major' => $user->major?->code,
                    'major_id' => $user->major?->id,
                    'must_change_password' => (bool) $user->must_change_password,
                    'last_login_at' => $user->last_login_at?->toIso8601String(),
                ] : null,
            ],
            'nav' => fn () => $this->nav($request),
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'import_errors' => fn () => $request->session()->get('import_errors'),
            ],
        ];
    }

    /**
     * Menu sidebar yang sudah disaring sesuai peran dan rute yang tersedia.
     *
     * @return array<int, array{url: string, label: string, icon: string, active: bool}>
     */
    protected function nav(Request $request): array
    {
        $staff = ['admin', 'pustakawan'];

        $items = [
            ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'roles' => $staff],
            ['route' => 'catalog.index', 'label' => 'Katalog', 'icon' => 'book', 'roles' => null],
            ['route' => 'books.index', 'label' => 'Buku', 'icon' => 'book', 'roles' => $staff],
            ['route' => 'categories.index', 'label' => 'Jenis koleksi', 'icon' => 'tag', 'roles' => $staff],
            ['route' => 'majors.index', 'label' => 'Jurusan', 'icon' => 'building', 'roles' => $staff],
            ['route' => 'classrooms.index', 'label' => 'Kelas', 'icon' => 'grid', 'roles' => $staff],
            ['route' => 'members.index', 'label' => 'Anggota', 'icon' => 'users', 'roles' => $staff],
            ['route' => 'alumni.index', 'label' => 'Alumni', 'icon' => 'users', 'roles' => $staff],
            ['route' => 'circulation.index', 'label' => 'Sirkulasi', 'icon' => 'swap', 'roles' => $staff],
            ['route' => 'loans.index', 'label' => 'Pinjaman', 'icon' => 'list', 'roles' => $staff],
            ['route' => 'fines.index', 'label' => 'Denda', 'icon' => 'cash', 'roles' => $staff],
            ['route' => 'reports.index', 'label' => 'Laporan', 'icon' => 'chart', 'roles' => $staff],
            ['route' => 'my.loans', 'label' => 'Riwayat saya', 'icon' => 'list', 'roles' => ['siswa', 'guru']],
            ['route' => 'users.index', 'label' => 'Users', 'icon' => 'users', 'roles' => ['admin']],
            ['route' => 'rules.index', 'label' => 'Aturan pinjam', 'icon' => 'cash', 'roles' => ['admin']],
            ['route' => 'logs.index', 'label' => 'Log aktivitas', 'icon' => 'list', 'roles' => ['admin']],
            ['route' => 'settings.index', 'label' => 'Pengaturan', 'icon' => 'cog', 'roles' => ['admin']],
        ];

        $role = $request->user()?->role->value;

        return collect($items)
            ->filter(fn (array $item): bool => Route::has($item['route']))
            ->filter(fn (array $item): bool => $item['roles'] === null || in_array($role, $item['roles'], true))
            ->map(function (array $item) use ($request): array {
                $prefix = str_contains($item['route'], '.') ? explode('.', $item['route'])[0].'.*' : $item['route'];

                return [
                    'url' => route($item['route']),
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'active' => $request->routeIs($prefix),
                ];
            })
            ->values()
            ->all();
    }
}
