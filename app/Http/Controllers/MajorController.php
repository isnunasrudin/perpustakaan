<?php

namespace App\Http\Controllers;

use App\Models\Major;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MajorController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $majors = Major::query()
            ->withCount('classrooms')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Majors/Index', [
            'majors' => $majors,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Majors/Form', ['major' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $major = Major::query()->create($this->validated($request));

        return redirect()->route('majors.index')
            ->with('status', 'Jurusan "'.$major->name.'" berhasil ditambahkan.');
    }

    public function edit(Major $major): Response
    {
        return Inertia::render('Majors/Form', ['major' => $major]);
    }

    public function update(Request $request, Major $major): RedirectResponse
    {
        $major->update($this->validated($request, $major));

        return redirect()->route('majors.index')
            ->with('status', 'Jurusan "'.$major->name.'" berhasil diperbarui.');
    }

    public function destroy(Major $major): RedirectResponse
    {
        if ($major->classrooms()->exists() || $major->users()->exists()) {
            return back()->withErrors(['major' => 'Jurusan "'.$major->name.'" masih dipakai oleh kelas atau anggota sehingga tidak dapat dihapus.']);
        }

        $major->delete();

        return redirect()->route('majors.index')
            ->with('status', 'Jurusan "'.$major->name.'" berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Major $major = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('majors', 'code')->ignore($major)],
            'name' => ['required', 'string', 'max:100', Rule::unique('majors', 'name')->ignore($major)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
