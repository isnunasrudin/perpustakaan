<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Major;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $majorId = $request->integer('major_id') ?: null;

        $classrooms = Classroom::query()
            ->with('major')
            ->withCount('users')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($majorId, fn ($query) => $query->where('major_id', $majorId))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('classrooms.index', [
            'classrooms' => $classrooms,
            'majors' => Major::query()->orderBy('code')->get(),
            'search' => $search,
            'majorId' => $majorId,
        ]);
    }

    public function create(): View
    {
        return view('classrooms.create', [
            'classroom' => new Classroom(['is_active' => true, 'grade_level' => 10]),
            'majors' => Major::query()->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $classroom = Classroom::query()->create($this->validated($request));

        return redirect()->route('classrooms.index')
            ->with('status', 'Kelas "'.$classroom->name.'" berhasil ditambahkan.');
    }

    public function edit(Classroom $classroom): View
    {
        return view('classrooms.edit', [
            'classroom' => $classroom,
            'majors' => Major::query()->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($this->validated($request, $classroom));

        return redirect()->route('classrooms.index')
            ->with('status', 'Kelas "'.$classroom->name.'" berhasil diperbarui.');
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
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
