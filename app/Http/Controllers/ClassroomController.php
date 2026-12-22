<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\User;
use App\Services\AlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClassroomController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $majorId = $request->integer('major_id') ?: null;
        $status = (string) $request->query('status', 'aktif');
        $status = in_array($status, ['aktif', 'nonaktif', 'semua'], true) ? $status : 'aktif';

        $classrooms = Classroom::query()
            ->with(['major', 'promotionTarget'])
            ->withCount('users')
            ->when($search !== '', fn ($query) => $query->whereLike('name', "%{$search}%"))
            ->when($majorId, fn ($query) => $query->where('major_id', $majorId))
            ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $mappedClasses = Classroom::query()
            ->where('promotion_action', '!=', 'none')
            ->withCount(['users as students_count' => fn ($query) => $query->where('role', 'siswa')])
            ->get();

        return Inertia::render('Classrooms/Index', [
            'classrooms' => $classrooms,
            'allClassrooms' => Classroom::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'grade_level']),
            'majors' => Major::query()->orderBy('code')->get(['id', 'code', 'name']),
            'promotionSummary' => [
                'classes' => $mappedClasses->where('students_count', '>', 0)->count(),
                'students' => (int) $mappedClasses->sum('students_count'),
                'graduates' => $mappedClasses->where('promotion_action', 'graduate')->where('students_count', '>', 0)->count(),
            ],
            'filters' => ['q' => $search, 'major_id' => $majorId, 'status' => $status],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Classrooms/Form', [
            'classroom' => null,
            'classrooms' => Classroom::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'grade_level']),
            'majors' => Major::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $classroom = Classroom::query()->create($this->validated($request));

        return redirect()->route('classrooms.index')
            ->with('status', 'Kelas "'.$classroom->name.'" berhasil ditambahkan.');
    }

    public function show(Request $request, Classroom $classroom): Response
    {
        $search = trim((string) $request->query('q', ''));

        $students = $classroom->users()
            ->where('role', Role::Siswa->value)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('username', "%{$search}%")
                        ->orWhereLike('nis_nip', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15, ['id', 'name', 'username', 'nis_nip', 'role', 'is_active'])
            ->withQueryString();

        return Inertia::render('Classrooms/Show', [
            'classroom' => $classroom->load('major:id,name'),
            'students' => $students,
            'filters' => ['q' => $search],
        ]);
    }

    public function edit(Classroom $classroom): Response
    {
        return Inertia::render('Classrooms/Form', [
            'classroom' => $classroom->load('promotionTarget'),
            'classrooms' => Classroom::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'grade_level']),
            'majors' => Major::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($this->validated($request, $classroom));

        return redirect()->route('classrooms.index')
            ->with('status', 'Kelas "'.$classroom->name.'" berhasil diperbarui.');
    }

    public function updatePromotion(Request $request, Classroom $classroom): RedirectResponse
    {
        $request->validate(['promotion' => ['nullable', 'string']]);
        [$action, $targetId] = $this->resolvePromotion($request->input('promotion'), $classroom);

        $classroom->update([
            'promotion_action' => $action,
            'promotion_target_id' => $targetId,
        ]);

        return back()->with('status', 'Arah naik kelas "'.$classroom->name.'" diperbarui.');
    }

    public function promoteAll(Request $request, AlumniService $alumni): RedirectResponse
    {
        $request->validate(['confirm_outstanding' => ['sometimes', 'boolean']]);

        $classes = Classroom::query()
            ->where('promotion_action', '!=', 'none')
            ->with('promotionTarget')
            ->get()
            ->sortByDesc('grade_level');

        // Ambil daftar siswa SEBELUM ada yang dipindahkan agar siswa yang baru
        // masuk ke kelas tujuan tidak ikut diproses dua kali.
        $snapshots = [];

        foreach ($classes as $classroom) {
            $ids = User::query()
                ->where('class_id', $classroom->id)
                ->where('role', 'siswa')
                ->pluck('id');

            if ($ids->isNotEmpty()) {
                $snapshots[] = ['classroom' => $classroom, 'ids' => $ids];
            }
        }

        if ($snapshots === []) {
            return back()->withErrors(['promotion' => 'Belum ada kelas dengan arah naik kelas dan siswa.']);
        }

        $graduateIds = collect($snapshots)
            ->filter(fn (array $snapshot): bool => $snapshot['classroom']->promotion_action === 'graduate')
            ->flatMap(fn (array $snapshot) => $snapshot['ids']);

        $alumni->requireOutstandingConfirmation(
            User::query()->whereIn('id', $graduateIds),
            $request->boolean('confirm_outstanding'),
        );

        $promoted = 0;
        $graduated = 0;
        $processedClasses = 0;
        $errors = [];

        foreach ($snapshots as $snapshot) {
            $classroom = $snapshot['classroom'];
            $ids = $snapshot['ids'];

            if ($classroom->promotion_action === 'class') {
                $target = $classroom->promotionTarget;

                if (! $target instanceof Classroom || $target->is($classroom)) {
                    $errors[] = '"'.$classroom->name.'": kelas tujuan tidak valid.';

                    continue;
                }

                User::query()->whereIn('id', $ids)->update(['class_id' => $target->id]);
                $promoted += $ids->count();
                $processedClasses++;

                ActivityLog::record(
                    'promoted',
                    $classroom,
                    'Menaikkan '.$ids->count().' siswa dari "'.$classroom->name.'" ke "'.$target->name.'" (massal).',
                );

                continue;
            }

            $students = User::query()->whereIn('id', $ids)->get();

            foreach ($students as $student) {
                try {
                    $alumni->transfer(
                        $student,
                        (int) now()->year,
                        'Lulus dari '.$classroom->name.' (naik kelas massal)',
                        allowOutstanding: true,
                    );
                    $graduated++;
                } catch (\Throwable $exception) {
                    $errors[] = $student->name.': '.$exception->getMessage();
                }
            }

            $processedClasses++;
            ActivityLog::record(
                'graduated',
                $classroom,
                'Meluluskan '.$students->count().' siswa dari "'.$classroom->name.'" ke alumni (massal).',
            );
        }

        $message = $processedClasses.' kelas diproses: '.$promoted.' siswa naik kelas, '.$graduated.' siswa lulus ke alumni.';

        if ($errors !== []) {
            $message .= ' '.count($errors).' masalah dilaporkan.';
        }

        return back()
            ->with('status', $message)
            ->with('import_errors', array_slice($errors, 0, 5));
    }

    public function promote(Request $request, Classroom $classroom, AlumniService $alumni): RedirectResponse
    {
        $request->validate(['confirm_outstanding' => ['sometimes', 'boolean']]);

        $classroom->load('promotionTarget');

        if ($classroom->promotion_action === 'none') {
            return back()->withErrors(['promotion' => 'Atur arah naik kelas terlebih dahulu.']);
        }

        $students = User::query()
            ->where('class_id', $classroom->id)
            ->where('role', 'siswa')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors(['promotion' => 'Tidak ada siswa di kelas "'.$classroom->name.'".']);
        }

        if ($classroom->promotion_action === 'class') {
            $target = $classroom->promotionTarget;

            if (! $target instanceof Classroom || $target->is($classroom)) {
                return back()->withErrors(['promotion' => 'Kelas tujuan tidak valid.']);
            }

            DB::transaction(function () use ($students, $target): void {
                User::query()
                    ->whereIn('id', $students->pluck('id'))
                    ->update(['class_id' => $target->id]);
            });

            ActivityLog::record(
                'promoted',
                $classroom,
                'Menaikkan '.$students->count().' siswa dari "'.$classroom->name.'" ke "'.$target->name.'".',
            );

            return back()->with('status', $students->count().' siswa dinaikkan dari "'.$classroom->name.'" ke "'.$target->name.'".');
        }

        $alumni->requireOutstandingConfirmation(
            User::query()->whereIn('id', $students->pluck('id')),
            $request->boolean('confirm_outstanding'),
        );

        $moved = 0;
        $failed = [];

        foreach ($students as $student) {
            try {
                $alumni->transfer(
                    $student,
                    (int) now()->year,
                    'Lulus dari '.$classroom->name,
                    allowOutstanding: true,
                );
                $moved++;
            } catch (\Throwable $exception) {
                $failed[] = $student->name.': '.$exception->getMessage();
            }
        }

        ActivityLog::record(
            'graduated',
            $classroom,
            'Meluluskan '.$moved.' siswa dari "'.$classroom->name.'" ke alumni.',
        );

        $message = $moved.' siswa diluluskan dari "'.$classroom->name.'" ke alumni.';

        if ($failed !== []) {
            $message .= ' '.count($failed).' siswa gagal diproses.';
        }

        return back()
            ->with('status', $message)
            ->with('import_errors', array_slice($failed, 0, 5));
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        if ($classroom->users()->exists()) {
            return back()->withErrors(['classroom' => 'Kelas "'.$classroom->name.'" masih memiliki anggota sehingga tidak dapat dihapus.']);
        }

        $classroom->delete();

        return redirect()->route('classrooms.index')
            ->with('status', 'Kelas "'.$classroom->name.'" berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Classroom $classroom = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('classes', 'name')->ignore($classroom)],
            'grade_level' => ['required', 'integer', Rule::in([10, 11, 12])],
            'major_id' => ['required', 'integer', 'exists:majors,id'],
            'is_active' => ['sometimes', 'boolean'],
            'promotion' => ['nullable', 'string'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        [$action, $targetId] = $this->resolvePromotion($data['promotion'] ?? null, $classroom);

        $data['promotion_action'] = $action;
        $data['promotion_target_id'] = $targetId;
        unset($data['promotion']);

        return $data;
    }

    /**
     * @return array{0: string, 1: int|null}
     */
    private function resolvePromotion(mixed $value, ?Classroom $classroom = null): array
    {
        $value = trim((string) $value);

        if ($value === '' || $value === 'none') {
            return ['none', null];
        }

        if ($value === 'graduate') {
            return ['graduate', null];
        }

        if (! ctype_digit($value)) {
            throw ValidationException::withMessages(['promotion' => 'Arah naik kelas tidak valid.']);
        }

        $target = Classroom::query()->find((int) $value);

        if ($target === null) {
            throw ValidationException::withMessages(['promotion' => 'Kelas tujuan tidak ditemukan.']);
        }

        if ($classroom !== null && $target->is($classroom)) {
            throw ValidationException::withMessages(['promotion' => 'Kelas tujuan tidak boleh sama dengan kelas asal.']);
        }

        return ['class', $target->id];
    }
}
