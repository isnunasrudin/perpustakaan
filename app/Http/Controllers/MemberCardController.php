<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Throwable;

class MemberCardController extends Controller
{
    /**
     * Halaman cetak kartu anggota (siap dicetak lewat browser).
     */
    public function index(Request $request): Response
    {
        $role = in_array($request->query('role'), [Role::Siswa->value, Role::Guru->value], true)
            ? (string) $request->query('role')
            : Role::Siswa->value;

        $classId = $request->integer('class_id') ?: null;
        $perPage = 240;

        $members = User::query()
            ->with(['classroom:id,name'])
            ->where('role', $role)
            ->where('is_active', true)
            ->when($classId, fn ($query) => $query->where('class_id', $classId))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage, ['id', 'name', 'username', 'nis_nip', 'role', 'class_id'])
            ->withQueryString();

        $generator = new BarcodeGeneratorSVG;

        $cards = $members->through(fn (User $member): array => [
            'id' => $member->id,
            'name' => $member->name,
            'code' => $member->nis_nip ?: $member->username,
            'classroom' => $member->classroom?->name,
            'role_label' => $member->role->label(),
            'role' => $member->role->value,
            'classroom_id' => $member->classroom?->id,
            'barcode' => $this->barcode($generator, $member->nis_nip ?: $member->username),
        ]);

        return Inertia::render('Print/Cards', [
            'cards' => $cards,
            'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'filters' => ['role' => $role, 'class_id' => $classId],
        ]);
    }

    private function barcode(BarcodeGeneratorSVG $generator, string $code): ?string
    {
        try {
            return $generator->getBarcode($code, BarcodeGeneratorSVG::TYPE_CODE_128, 2, 36);
        } catch (Throwable) {
            return null;
        }
    }
}
