<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Exceptions\CirculationException;
use App\Models\Alumnus;
use App\Models\Classroom;
use App\Models\Loan;
use App\Models\User;
use App\Services\AlumniService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlumniController extends Controller
{
    public function __construct(private readonly AlumniService $service) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $classId = (int) $request->query('class_id', 0) ?: null;
        $year = (int) $request->query('year', 0) ?: null;

        $alumni = Alumnus::query()
            ->with(['classroom:id,name', 'major:id,name'])
            ->withCount(['loans', 'fines'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('username', "%{$search}%")
                        ->orWhereLike('nis_nip', "%{$search}%");
                });
            })
            ->when($classId !== null, fn ($query) => $query->where('class_id', $classId))
            ->when($year !== null, fn ($query) => $query->where('graduation_year', $year))
            ->orderByDesc('transferred_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Alumni/Index', [
            'alumni' => $alumni,
            'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'filters' => ['q' => $search, 'class_id' => $classId, 'year' => $year],
            'summary' => [
                'total' => Alumnus::query()->count(),
                'tahun_ini' => Alumnus::query()->whereYear('transferred_at', now()->year)->count(),
                'pinjaman' => (int) Loan::query()
                    ->where('borrower_type', Alumnus::class)
                    ->count(),
            ],
        ]);
    }

    public function show(Alumnus $alumnus): Response
    {
        $alumnus->load(['classroom', 'major']);
        $alumnus->loadCount(['loans', 'fines']);

        $loans = $alumnus->loans()
            ->with('copy.book:id,title')
            ->orderByDesc('borrowed_at')
            ->paginate(15, ['*'], 'loans_page')
            ->withQueryString();

        return Inertia::render('Alumni/Show', [
            'alumnus' => $alumnus,
            'loans' => $loans,
            'fines' => $alumnus->fines()->with('loan')->latest('id')->paginate(15, ['*'], 'fines_page')->withQueryString(),
        ]);
    }

    public function transfer(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->role === Role::Siswa, 403, 'Hanya akun siswa yang dapat dipindahkan ke alumni.');

        $data = $request->validate([
            'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $alumnus = $this->service->transfer(
                $member,
                $data['graduation_year'] ?? null,
                $data['notes'] ?? null,
            );
        } catch (CirculationException $exception) {
            return back()->withErrors(['member' => $exception->getMessage()]);
        }

        return redirect()->route('alumni.show', $alumnus)
            ->with('status', 'Anggota "'.$alumnus->name.'" dipindahkan ke alumni. Riwayat pinjaman tetap tersimpan.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
        ]);

        $classroom = Classroom::query()->findOrFail($data['class_id']);
        $result = $this->service->transferClassroom($classroom, $data['graduation_year'] ?? null);

        $message = $result['transferred'].' anggota dipindahkan ke alumni.';

        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' dilewati karena masih memiliki pinjaman aktif.';
        }

        return back()->with('status', $message);
    }
}
