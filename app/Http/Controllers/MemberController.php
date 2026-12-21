<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Major;
use App\Models\User;
use App\Services\ImportTemplateService;
use App\Services\SpreadsheetReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $classId = $request->integer('class_id') ?: null;
        $managingUsers = $this->managingUsers();
        $status = (string) $request->query('status', '');

        $members = User::query()
            ->with(['classroom:id,name', 'major:id,code'])
            ->when(! $managingUsers, fn ($query) => $query->whereIn('role', [Role::Siswa->value, Role::Guru->value]))
            ->when($managingUsers && in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', function ($query) use ($search, $managingUsers): void {
                $query->where(function ($query) use ($search, $managingUsers): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('username', "%{$search}%")
                        ->orWhereLike('nis_nip', "%{$search}%");

                    if ($managingUsers) {
                        $query->orWhereLike('email', "%{$search}%");
                    }
                });
            })
            ->when(in_array($role, Role::values(), true), fn ($query) => $query->where('role', $role))
            ->when($classId, fn ($query) => $query->where('class_id', $classId))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        if ($managingUsers) {
            return Inertia::render('Users/Index', [
                'users' => $members,
                'roles' => $this->roleOptions(),
                'filters' => ['q' => $search, 'role' => $role, 'status' => $status],
            ]);
        }

        return Inertia::render('Members/Index', [
            'members' => $members,
            'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'roles' => $this->roleOptions($this->assignableRoles()),
            'filters' => ['q' => $search, 'role' => $role, 'class_id' => $classId],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Members/Form', [
            'member' => null,
            'managingUsers' => $this->managingUsers(),
            'roles' => $this->roleOptions($this->assignableRoles()),
            'classrooms' => Classroom::query()->with('major:id,code')->orderBy('name')->get(['id', 'name', 'major_id']),
            'majors' => Major::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $generated = blank($data['password'] ?? null);

        $data['password'] = $generated
            ? (Role::from($data['role'])->isStaff() ? Str::password(16) : ($data['nis_nip'] ?? $data['username']))
            : $data['password'];
        $data['must_change_password'] = $generated || Role::from($data['role'])->isStaff();
        $data['is_active'] = $request->boolean('is_active', true);

        $member = User::query()->create($data);

        ActivityLog::record('created', $member, 'Menambah akun "'.$member->name.'"');

        return redirect()->route($this->indexRoute())
            ->with('status', 'Akun "'.$member->name.'" berhasil ditambahkan.'
                .($generated ? ' Kata sandi awal: '.$data['password'].' (wajib diganti saat login pertama).' : ''));
    }

    public function edit(User $member): Response
    {
        $this->ensureManageable($member);

        return Inertia::render('Members/Form', [
            'member' => $member->load(['classroom:id,name', 'major:id,code']),
            'managingUsers' => $this->managingUsers(),
            'editingSelf' => $member->is(auth()->user()),
            'roles' => $this->roleOptions($this->assignableRoles()),
            'classrooms' => Classroom::query()->with('major:id,code')->orderBy('name')->get(['id', 'name', 'major_id']),
            'majors' => Major::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $this->ensureManageable($member);
        $data = $this->validated($request, $member);
        $data['is_active'] = $request->boolean('is_active', $member->is_active);

        if ($member->is($request->user())) {
            if ($data['role'] !== $member->role->value || ! $data['is_active']) {
                return back()->withErrors(['role' => 'Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri.']);
            }

            if (filled($data['password'] ?? null)) {
                return back()->withErrors(['password' => 'Ubah kata sandi akun sendiri melalui halaman Profil.']);
            }
        }

        $promotedToStaff = ! $member->isStaff() && Role::from($data['role'])->isStaff();
        $temporaryPassword = $promotedToStaff && blank($data['password'] ?? null) ? Str::password(16) : null;

        if ($temporaryPassword !== null) {
            $data['password'] = $temporaryPassword;
            $data['must_change_password'] = true;
        } elseif (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['must_change_password'] = Role::from($data['role'])->isStaff();
        }

        $member->update($data);

        ActivityLog::record('updated', $member, 'Mengubah data akun "'.$member->name.'"');

        return redirect()->route($this->indexRoute())
            ->with('status', 'Data akun "'.$member->name.'" berhasil diperbarui.'
                .($temporaryPassword !== null ? ' Kata sandi sementara: '.$temporaryPassword.' (wajib diganti saat login berikutnya).' : ''));
    }

    public function destroy(User $member): RedirectResponse
    {
        $this->ensureManageable($member);

        if ($member->is(auth()->user())) {
            return back()->withErrors(['member' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        if ($member->loans()->exists() || $member->fines()->exists()
            || Loan::query()->where('borrowed_by', $member->id)->orWhere('returned_to', $member->id)->exists()
            || Fine::query()->where('processed_by', $member->id)->exists()) {
            return back()->withErrors(['member' => 'Akun memiliki riwayat pinjaman atau denda. Nonaktifkan akun untuk mempertahankan riwayat.']);
        }

        ActivityLog::record('deleted', $member, 'Menghapus akun "'.$member->name.'"');
        $member->delete();

        return redirect()->route($this->indexRoute())
            ->with('status', 'Akun "'.$member->name.'" berhasil dihapus.');
    }

    public function toggleActive(User $member): RedirectResponse
    {
        $this->ensureManageable($member);

        if ($member->is(auth()->user())) {
            return back()->withErrors(['member' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $member->update(['is_active' => ! $member->is_active]);

        ActivityLog::record('updated', $member, ($member->is_active ? 'Mengaktifkan' : 'Menonaktifkan').' akun "'.$member->name.'"');

        return back()->with('status', 'Akun "'.$member->name.'" kini '
            .($member->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function resetPassword(User $member): RedirectResponse
    {
        $this->ensureManageable($member);

        if ($member->is(auth()->user())) {
            return back()->withErrors(['member' => 'Ubah kata sandi akun sendiri melalui halaman Profil.']);
        }

        $password = $member->isStaff() ? Str::password(16) : ($member->nis_nip ?: $member->username);

        $member->update([
            'password' => $password,
            'must_change_password' => true,
        ]);

        ActivityLog::record('updated', $member, 'Mereset kata sandi "'.$member->name.'"');

        return back()->with('status', 'Kata sandi "'.$member->name.'" direset menjadi: '.$password
            .' (wajib diganti saat login berikutnya).');
    }

    public function importTemplate(ImportTemplateService $templates): BinaryFileResponse
    {
        return response()
            ->download($templates->member(), 'template-impor-anggota.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function preview(Request $request, SpreadsheetReader $reader): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ], [
            'file.mimes' => 'Berkas harus berformat CSV, XLSX, atau XLS.',
        ]);

        $rows = $this->readSpreadsheet($request->file('file'), $reader);
        $items = [];
        $summary = ['total' => 0, 'valid' => 0, 'skipped' => 0, 'error' => 0];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $username = trim((string) ($row['username'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '' && $username === '' && implode('', $row) === '') {
                continue;
            }

            $summary['total']++;
            $status = 'valid';
            $message = 'Siap diimpor.';
            $role = Role::tryFrom(strtolower(trim((string) ($row['role'] ?? 'siswa')))) ?? Role::Siswa;
            $classroom = filled($row['class'] ?? null)
                ? Classroom::query()->whereLike('name', trim((string) $row['class']))->first()
                : null;
            $major = filled($row['major'] ?? null)
                ? Major::query()->where('code', strtoupper(trim((string) $row['major'])))
                    ->orWhereLike('name', trim((string) $row['major']))->first()
                : null;

            if (str_starts_with(mb_strtolower($name), 'contoh')) {
                $status = 'skipped';
                $message = 'Baris contoh template — otomatis dilewati.';
            } elseif ($role->isStaff()) {
                $status = 'error';
                $message = 'Akun petugas dikelola melalui menu Users.';
            } elseif ($username === '' || $name === '') {
                $status = 'error';
                $message = 'Kolom nama dan username wajib diisi.';
            } elseif (User::withTrashed()
                ->where('username', $username)
                ->when(filled($row['nis_nip'] ?? null), fn ($query) => $query->orWhere('nis_nip', $row['nis_nip']))
                ->exists()) {
                $status = 'skipped';
                $message = 'Username/NIS sudah terdaftar.';
            } elseif ($role === Role::Siswa && filled($row['class'] ?? null) && ! $classroom) {
                $message = 'Kelas "'.trim((string) $row['class']).'" tidak ditemukan — diimpor tanpa kelas.';
            }

            if ($status !== 'error') {
                $summary[$status === 'skipped' ? 'skipped' : 'valid']++;
            } else {
                $summary['error']++;
            }

            $items[] = [
                'line' => $line,
                'primary' => $name !== '' ? $name : '—',
                'secondary' => $username !== '' ? $username : '—',
                'meta' => $role->value.' · '.($classroom?->name ?? ($major?->code ?? 'tanpa kelas/jurusan')),
                'status' => $status,
                'message' => $message,
            ];
        }

        return response()->json([
            'summary' => $summary,
            'rows' => array_slice($items, 0, 100),
            'truncated' => count($items) > 100,
        ]);
    }

    public function import(Request $request, SpreadsheetReader $reader): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ], [
            'file.mimes' => 'Berkas harus berformat CSV, XLSX, atau XLS.',
        ]);

        $rows = $this->readSpreadsheet($request->file('file'), $reader);

        if ($rows === []) {
            return back()->withErrors(['file' => 'Berkas tidak berisi data yang dapat dibaca.']);
        }

        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $username = trim((string) ($row['username'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            // Baris contoh pada template berawalan "Contoh:" — tidak diimpor.
            if (str_starts_with(mb_strtolower($name), 'contoh')) {
                $skipped++;

                continue;
            }

            if ($username === '' || $name === '') {
                $skipped++;
                $errors[] = "Baris {$line}: kolom nama dan username wajib diisi.";

                continue;
            }

            $exists = User::withTrashed()
                ->where('username', $username)
                ->when(filled($row['nis_nip'] ?? null), fn ($query) => $query->orWhere('nis_nip', $row['nis_nip']))
                ->exists();

            if ($exists) {
                $skipped++;
                $errors[] = "Baris {$line}: username/NIS {$username} sudah terdaftar.";

                continue;
            }

            $role = Role::tryFrom(strtolower(trim((string) ($row['role'] ?? 'siswa')))) ?? Role::Siswa;

            if ($role->isStaff()) {
                $skipped++;
                $errors[] = "Baris {$line}: akun petugas dikelola melalui menu Users.";

                continue;
            }

            $classroom = filled($row['class'] ?? null)
                ? Classroom::query()->whereLike('name', trim((string) $row['class']))->first()
                : null;
            $major = filled($row['major'] ?? null)
                ? Major::query()->where('code', strtoupper(trim((string) $row['major'])))
                    ->orWhereLike('name', trim((string) $row['major']))->first()
                : null;

            DB::transaction(function () use ($row, $name, $username, $role, $classroom, $major): void {
                User::query()->create([
                    'name' => $name,
                    'username' => $username,
                    'nis_nip' => filled($row['nis_nip'] ?? null) ? trim((string) $row['nis_nip']) : null,
                    'email' => filled($row['email'] ?? null) ? trim((string) $row['email']) : null,
                    'phone' => filled($row['phone'] ?? null) ? trim((string) $row['phone']) : null,
                    'role' => $role,
                    'class_id' => $role === Role::Siswa ? $classroom?->id : null,
                    'major_id' => $role === Role::Siswa ? $classroom?->major_id : $major?->id,
                    'password' => filled($row['nis_nip'] ?? null) ? trim((string) $row['nis_nip']) : $username,
                    'is_active' => true,
                    'must_change_password' => true,
                ]);
            });

            $created++;
        }

        $message = "Import selesai: {$created} anggota ditambahkan, {$skipped} baris dilewati.";

        return redirect()->route('members.index')
            ->with('status', $message)
            ->with('import_errors', array_slice($errors, 0, 5));
    }

    /**
     * @param  array<int, Role>|null  $roles
     * @return array<int, array{value: string, label: string}>
     */
    private function roleOptions(?array $roles = null): array
    {
        return array_map(
            fn (Role $role): array => ['value' => $role->value, 'label' => $role->label()],
            $roles ?? Role::cases(),
        );
    }

    /**
     * Peran yang boleh dibuat oleh pengguna saat ini.
     *
     * @return array<int, Role>
     */
    private function assignableRoles(): array
    {
        return $this->managingUsers() ? Role::cases() : [Role::Siswa, Role::Guru];
    }

    private function managingUsers(): bool
    {
        return request()->routeIs('users.*') && auth()->user()?->isAdmin();
    }

    private function indexRoute(): string
    {
        return $this->managingUsers() ? 'users.index' : 'members.index';
    }

    private function ensureManageable(User $member): void
    {
        abort_if($member->isStaff() && ! $this->managingUsers(), 403, 'Akun petugas dikelola melalui menu Users.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $member = null): array
    {
        $roleValues = array_map(fn (Role $role): string => $role->value, $this->assignableRoles());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($member)],
            'nis_nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nis_nip')->ignore($member)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in($roleValues)],
            'class_id' => ['nullable', 'integer', 'exists:classes,id', Rule::requiredIf(fn (): bool => $request->input('role') === Role::Siswa->value
                && ($member === null || $member->role !== Role::Siswa || $member->class_id !== null))],
            'major_id' => ['nullable', 'integer', 'exists:majors,id'],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (($data['role'] ?? null) !== Role::Siswa->value) {
            $data['class_id'] = null;
        }

        return $data;
    }

    /**
     * @return array<int, array<string, string|null>>
     */
    private function readSpreadsheet(UploadedFile $file, SpreadsheetReader $reader): array
    {
        $matrix = $reader->matrix($file);

        if ($matrix === []) {
            return [];
        }

        $aliases = [
            'nama' => 'name', 'name' => 'name',
            'username' => 'username', 'user' => 'username',
            'nis' => 'nis_nip', 'nis_nip' => 'nis_nip', 'nisn' => 'nis_nip', 'nip' => 'nis_nip',
            'role' => 'role', 'peran' => 'role',
            'kelas' => 'class', 'class' => 'class',
            'jurusan' => 'major', 'major' => 'major',
            'telepon' => 'phone', 'phone' => 'phone', 'hp' => 'phone',
            'email' => 'email',
        ];

        $header = array_shift($matrix);
        $columns = array_map(
            fn (string $column): ?string => $aliases[strtolower(trim($column))] ?? null,
            $header,
        );

        $rows = [];

        foreach (array_slice($matrix, 0, 2000) as $line) {
            $row = [];

            foreach ($columns as $position => $column) {
                if ($column === null) {
                    continue;
                }

                $row[$column] = trim((string) ($line[$position] ?? ''));
            }

            $rows[] = $row;
        }

        return $rows;
    }
}
