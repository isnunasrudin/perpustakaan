<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    /**
     * Definisi kelompok pengaturan beserta keterangannya.
     *
     * @var array<string, array{label: string, description: string}>
     */
    public const GROUPS = [
        'aplikasi' => [
            'label' => 'Identitas aplikasi',
            'description' => 'Dipakai pada judul halaman, sidebar, dan kop laporan.',
        ],
        'sirkulasi' => [
            'label' => 'Aturan peminjaman',
            'description' => 'Batas jumlah buku, lama pinjam, dan perpanjangan.',
        ],
        'denda' => [
            'label' => 'Tarif denda',
            'description' => 'Denda keterlambatan per hari dan batas maksimalnya.',
        ],
        'inventaris' => [
            'label' => 'Penomoran inventaris',
            'description' => 'Pola kode eksemplar yang dibuat otomatis.',
        ],
    ];

    /**
     * Daftar kolom pengaturan: kunci, label, jenis input, dan aturan validasi.
     *
     * @return array<int, array{key: string, group: string, label: string, hint: ?string, type: string, input: string, rules: array<int, string>}>
     */
    public static function fields(): array
    {
        return [
            ['key' => 'app.name', 'group' => 'aplikasi', 'label' => 'Nama aplikasi',
                'hint' => 'Muncul di judul tab, sidebar, dan halaman login.',
                'type' => 'string', 'input' => 'text', 'rules' => ['required', 'string', 'max:100']],

            ['key' => 'app.school', 'group' => 'aplikasi', 'label' => 'Nama sekolah',
                'hint' => null, 'type' => 'string', 'input' => 'text', 'rules' => ['required', 'string', 'max:100']],

            ['key' => 'app.academic_year', 'group' => 'aplikasi', 'label' => 'Tahun ajaran',
                'hint' => 'Format YYYY/YYYY, contoh 2026/2027.',
                'type' => 'string', 'input' => 'text', 'rules' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/']],

            ['key' => 'app.headmaster', 'group' => 'aplikasi', 'label' => 'Kepala sekolah',
                'hint' => 'Untuk tanda tangan pada laporan.', 'type' => 'string', 'input' => 'text',
                'rules' => ['nullable', 'string', 'max:100']],

            ['key' => 'app.librarian', 'group' => 'aplikasi', 'label' => 'Kepala perpustakaan',
                'hint' => 'Untuk tanda tangan pada laporan.', 'type' => 'string', 'input' => 'text',
                'rules' => ['nullable', 'string', 'max:100']],

            ['key' => 'loan.max_books_siswa', 'group' => 'sirkulasi', 'label' => 'Maks. buku siswa',
                'hint' => 'Jumlah eksemplar yang boleh dipinjam sekaligus.', 'type' => 'int', 'input' => 'number',
                'rules' => ['required', 'integer', 'min:1', 'max:20']],

            ['key' => 'loan.max_books_guru', 'group' => 'sirkulasi', 'label' => 'Maks. buku guru',
                'hint' => null, 'type' => 'int', 'input' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:20']],

            ['key' => 'loan.days_siswa', 'group' => 'sirkulasi', 'label' => 'Lama pinjam siswa (hari)',
                'hint' => null, 'type' => 'int', 'input' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:90']],

            ['key' => 'loan.days_guru', 'group' => 'sirkulasi', 'label' => 'Lama pinjam guru (hari)',
                'hint' => null, 'type' => 'int', 'input' => 'number', 'rules' => ['required', 'integer', 'min:1', 'max:90']],

            ['key' => 'loan.max_extensions_siswa', 'group' => 'sirkulasi', 'label' => 'Maks. perpanjangan siswa',
                'hint' => 'Isi 0 bila perpanjangan tidak diizinkan.', 'type' => 'int', 'input' => 'number',
                'rules' => ['required', 'integer', 'min:0', 'max:5']],

            ['key' => 'loan.max_extensions_guru', 'group' => 'sirkulasi', 'label' => 'Maks. perpanjangan guru',
                'hint' => null, 'type' => 'int', 'input' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:5']],

            ['key' => 'fine.per_day_siswa', 'group' => 'denda', 'label' => 'Denda per hari — siswa (Rp)',
                'hint' => null, 'type' => 'int', 'input' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:100000']],

            ['key' => 'fine.per_day_guru', 'group' => 'denda', 'label' => 'Denda per hari — guru (Rp)',
                'hint' => null, 'type' => 'int', 'input' => 'number', 'rules' => ['required', 'integer', 'min:0', 'max:100000']],

            ['key' => 'fine.max_percent_of_price', 'group' => 'denda', 'label' => 'Batas denda (% harga buku)',
                'hint' => 'Contoh: 100 berarti denda tidak melebihi harga buku.', 'type' => 'int', 'input' => 'number',
                'rules' => ['required', 'integer', 'min:0', 'max:500']],

            ['key' => 'inventory.code_format', 'group' => 'inventaris', 'label' => 'Format kode inventaris',
                'hint' => 'Placeholder: {kategori}, {tahun}, {urut}. Wajib memuat {urut}.',
                'type' => 'string', 'input' => 'text', 'rules' => ['required', 'string', 'max:50', 'regex:/\{urut\}/']],

            ['key' => 'inventory.code_padding', 'group' => 'inventaris', 'label' => 'Jumlah digit nomor urut',
                'hint' => 'Contoh: 4 menghasilkan 0001.', 'type' => 'int', 'input' => 'number',
                'rules' => ['required', 'integer', 'min:1', 'max:8']],
        ];
    }

    /**
     * Nama input pada form. PHP mengubah titik pada nama variabel POST menjadi
     * garis bawah, sehingga titik pada kunci setting diganti lebih dulu.
     */
    public static function inputName(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function index(): Response
    {
        $values = Setting::allCached();
        $categories = Category::query()->orderBy('code')->limit(1)->value('code') ?? '600';

        $sampleCode = str_replace(
            ['{kategori}', '{tahun}', '{urut}'],
            [$categories, (string) date('Y'), str_pad('1', (int) ($values['inventory.code_padding'] ?? 4), '0', STR_PAD_LEFT)],
            (string) ($values['inventory.code_format'] ?? '{kategori}-{tahun}-{urut}'),
        );

        return Inertia::render('Settings/Index', [
            'groups' => self::GROUPS,
            'fields' => self::fields(),
            'values' => $values,
            'sampleCode' => $sampleCode,
            'backups' => $this->backups(),
        ]);
    }

    /**
     * Jalankan pencadangan database secara manual.
     */
    public function backup(): RedirectResponse
    {
        Artisan::call('sip:backup');

        $output = trim(Artisan::output());

        return back()->with('status', $output !== '' ? $output : 'Backup dijalankan.');
    }

    /**
     * Daftar berkas cadangan terakhir.
     *
     * @return array<int, array{name: string, size: string, time: string}>
     */
    private function backups(): array
    {
        $directory = storage_path('app/backups');

        if (! File::isDirectory($directory)) {
            return [];
        }

        return collect(File::files($directory))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->take(10)
            ->map(fn ($file): array => [
                'name' => $file->getFilename(),
                'size' => number_format($file->getSize() / 1024, 0, ',', '.').' KB',
                'time' => formatTanggal(date('c', $file->getMTime()), 'datetime'),
            ])
            ->values()
            ->all();
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = self::fields();

        $rules = [];
        $attributes = [];

        foreach ($fields as $field) {
            $input = self::inputName($field['key']);
            $rules[$input] = $field['rules'];
            $attributes[$input] = mb_strtolower($field['label']);
        }

        $data = $request->validate($rules, [
            self::inputName('app.academic_year').'.regex' => 'Tahun ajaran harus berformat YYYY/YYYY, contoh 2026/2027.',
            self::inputName('inventory.code_format').'.regex' => 'Format kode inventaris wajib memuat placeholder {urut}.',
        ], $attributes);

        foreach ($fields as $field) {
            $input = self::inputName($field['key']);

            if (! array_key_exists($input, $data)) {
                continue;
            }

            Setting::set(
                $field['key'],
                $data[$input],
                $field['type'],
                $field['group'],
                $field['label'],
            );
        }

        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => 'updated',
            'subject_type' => Setting::class,
            'subject_id' => null,
            'description' => 'Mengubah pengaturan aplikasi',
            'ip' => $request->ip(),
        ]);

        return redirect()->route('settings.index')->with('status', 'Pengaturan berhasil disimpan.');
    }
}
