<?php

namespace App\Http\Controllers;

use App\Exceptions\CirculationException;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\FineCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CirculationController extends Controller
{
    public function __construct(
        private readonly CirculationService $circulation,
        private readonly FineCalculator $fines,
    ) {}

    public function index(Request $request): View
    {
        $memberQuery = trim((string) $request->query('member', ''));
        $codeQuery = trim((string) $request->query('code', ''));

        $member = $memberQuery !== '' ? $this->findMember($memberQuery) : null;
        $copy = $codeQuery !== '' ? $this->findCopy($codeQuery) : null;

        $activeLoans = collect();
        $quotas = null;
        $unpaidFine = 0;
        $overdueCount = 0;

        if ($member) {
            $member->load(['classroom', 'major']);

            $activeLoans = $member->loans()
                ->active()
                ->with('copy.book')
                ->orderBy('due_at')
                ->get();

            $quotas = [
                'active' => $activeLoans->count(),
                'max' => $this->circulation->maxBooks($member),
                'days' => $this->circulation->loanDays($member),
                'extensions' => $this->circulation->maxExtensions($member),
            ];

            $unpaidFine = $this->circulation->outstandingFineTotal($member);
            $overdueCount = $activeLoans->filter(fn (Loan $loan): bool => $loan->isOverdue())->count();
        }

        $activeLoan = null;
        $finePreview = null;

        if ($copy) {
            $copy->load('book.category');

            $activeLoan = $copy->loans()
                ->active()
                ->with(['user.classroom', 'borrowedBy'])
                ->first();

            if ($activeLoan) {
                $finePreview = $this->fines->summary($activeLoan);
            }
        }

        return view('circulation.index', [
            'memberQuery' => $memberQuery,
            'codeQuery' => $codeQuery,
            'member' => $member,
            'copy' => $copy,
            'activeLoans' => $activeLoans,
            'quotas' => $quotas,
            'unpaidFine' => $unpaidFine,
            'overdueCount' => $overdueCount,
            'activeLoan' => $activeLoan,
            'finePreview' => $finePreview,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_code' => ['required', 'string', 'max:50'],
            'member' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'inventory_code.required' => 'Kode eksemplar wajib diisi.',
            'member.required' => 'Anggota wajib dipilih.',
        ]);

        $copy = $this->findCopy($data['inventory_code']);
        $member = $this->findMember($data['member']);

        if ($copy === null) {
            return back()->withInput()->withErrors([
                'inventory_code' => 'Eksemplar dengan kode "'.$data['inventory_code'].'" tidak ditemukan.',
            ]);
        }

        if ($member === null) {
            return back()->withInput()->withErrors([
                'member' => 'Anggota "'.$data['member'].'" tidak ditemukan. Gunakan username atau NIS/NIP yang tepat.',
            ]);
        }

        try {
            $loan = $this->circulation->borrow($copy, $member, $request->user(), $data['notes'] ?? null);
        } catch (CirculationException $exception) {
            return back()->withInput()->withErrors(['circulation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('circulation.index', ['member' => $member->username])
            ->with('status', 'Peminjaman '.$loan->code.' tercatat. Jatuh tempo '.formatTanggal($loan->due_at).'.');
    }

    public function returnBook(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'pay_fine' => ['sometimes', 'boolean'],
            'waive_reason' => ['nullable', 'string', 'min:5', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->circulation->returnBook(
                $loan,
                $request->user(),
                $request->boolean('pay_fine'),
                $data['waive_reason'] ?? null,
                $data['notes'] ?? null,
            );
        } catch (CirculationException $exception) {
            return back()->withErrors(['circulation' => $exception->getMessage()]);
        }

        $message = 'Pengembalian '.$result['loan']->code.' tercatat.';

        if ($result['fine'] instanceof Fine) {
            $fine = $result['fine'];
            $message .= ' Denda keterlambatan '.formatRupiah($fine->amount).(
                $fine->isPaid()
                    ? ($fine->isWaived() ? ' dibebaskan.' : ' sudah dibayar.')
                    : ' belum dibayar.'
            );
        }

        return redirect()
            ->route('circulation.index', ['member' => $result['loan']->user->username])
            ->with('status', $message);
    }

    public function extend(Request $request, Loan $loan): RedirectResponse
    {
        try {
            $updated = $this->circulation->extend($loan, $request->user());
        } catch (CirculationException $exception) {
            return back()->withErrors(['circulation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('circulation.index', ['member' => $updated->user->username])
            ->with('status', 'Perpanjangan '.$updated->code.' berhasil. Jatuh tempo baru '.formatTanggal($updated->due_at).'.');
    }

    public function markLost(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->circulation->markLost($loan, $request->user(), $data['notes'] ?? null);
        } catch (CirculationException $exception) {
            return back()->withErrors(['circulation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('loans.show', $result['loan'])
            ->with('status', 'Eksemplar ditandai hilang. Denda '.formatRupiah($result['fine']->amount).' tercatat atas nama '.$result['loan']->user->name.'.');
    }

    protected function findMember(string $query): ?User
    {
        return User::query()
            ->where(fn ($builder) => $builder->where('username', $query)->orWhere('nis_nip', $query))
            ->first()
            ?? User::query()->where('name', 'like', '%'.$query.'%')->orderBy('name')->first();
    }

    protected function findCopy(string $query): ?BookCopy
    {
        $code = strtoupper(trim($query));

        return BookCopy::query()->where('inventory_code', $code)->first()
            ?? BookCopy::query()->where('inventory_code', 'like', '%'.$code.'%')->orderBy('inventory_code')->first();
    }
}
