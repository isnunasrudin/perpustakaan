<?php

namespace App\Http\Controllers;

use App\Exceptions\CirculationException;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use App\Services\CirculationService;
use App\Services\FineCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CirculationController extends Controller
{
    public function __construct(
        private readonly CirculationService $circulation,
        private readonly FineCalculator $fines,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        // URL lama berbasis query diarahkan ke URL rapi (/sirkulasi/anggota/...).
        if ($request->filled('code')) {
            return redirect()->route('circulation.copy', ['code' => $request->query('code')]);
        }

        if ($request->filled('member')) {
            return redirect()->route('circulation.member', ['member' => $request->query('member')]);
        }

        return Inertia::render('Circulation/Index', $this->lookupData(includeMemberOptions: true));
    }

    /**
     * Halaman sirkulasi dengan konteks anggota (URL rapi, bisa dibagikan).
     */
    public function member(string $member): Response
    {
        return Inertia::render('Circulation/Index', $this->lookupData(memberQuery: $member, selectMember: true, includeMemberOptions: true));
    }

    /**
     * Halaman sirkulasi dengan konteks eksemplar.
     */
    public function copy(string $code): Response
    {
        return Inertia::render('Circulation/Index', $this->lookupData(codeQuery: $code, includeMemberOptions: true));
    }

    /**
     * Data hasil pencarian langsung (dipanggil lewat fetch dari halaman Vue).
     */
    public function lookup(Request $request): JsonResponse
    {
        $member = trim((string) $request->query('member', ''));
        $code = trim((string) $request->query('code', ''));

        if ($member !== '' && $code !== '') {
            $member = '';
        }

        return response()->json($this->lookupData($member, $code));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_code' => ['required', 'string', 'max:50'],
            'member' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
            'context' => ['nullable', 'in:member,copy'],
        ], [
            'inventory_code.required' => 'Kode eksemplar wajib diisi.',
            'member.required' => 'Anggota wajib dipilih.',
        ]);

        [$copy] = $this->resolveCopy($data['inventory_code']);
        [$member] = $this->resolveMember($data['member']);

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

        return redirect(route('circulation.member', ['member' => $member->username]))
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

        return redirect(route('circulation.index'))
            ->with('status', $message);
    }

    public function extend(Request $request, Loan $loan): RedirectResponse
    {
        try {
            $updated = $this->circulation->extend($loan, $request->user());
        } catch (CirculationException $exception) {
            return back()->withErrors(['circulation' => $exception->getMessage()]);
        }

        return redirect(route('circulation.index'))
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

        return redirect(route('circulation.index'))
            ->with('status', 'Eksemplar ditandai hilang. Denda '.formatRupiah($result['fine']->amount).' tercatat atas nama '.($result['loan']->borrower?->name ?? 'anggota').'.');
    }

    /**
     * Siapkan seluruh data yang dipakai halaman sirkulasi maupun fragmen AJAX.
     *
     * @return array<string, mixed>
     */
    private function lookupData(string $memberQuery = '', string $codeQuery = '', bool $selectMember = false, bool $includeMemberOptions = false): array
    {

        [$member, $memberCandidates] = $memberQuery === ''
            ? [null, collect()]
            : $this->resolveMember($memberQuery, $selectMember);

        [$copy, $copyCandidates] = $codeQuery === ''
            ? [null, collect()]
            : $this->resolveCopy($codeQuery);

        $activeLoans = new LengthAwarePaginator([], 0, 15, 1, ['pageName' => 'active_page']);
        $quotas = null;
        $unpaidFine = 0;
        $overdueCount = 0;

        if ($member) {
            $member->load(['classroom', 'major']);

            $activeLoans = $member->loans()
                ->active()
                ->with('copy.book')
                ->orderBy('due_at')
                ->orderBy('id')
                ->paginate(15, ['*'], 'active_page')
                ->withPath(route('circulation.member', ['member' => $member->username]));

            $rule = $this->circulation->defaultRule($member);

            $activeLoans->getCollection()->each(function (Loan $loan) use ($member): void {
                $loan->setAttribute(
                    'max_extensions',
                    $this->circulation->ruleFor($member, $loan->copy?->book?->category_id, $loan->copy?->book?->collection_type_id)->max_extensions,
                );
            });

            $quotas = [
                'active' => $activeLoans->total(),
                'max' => max(1, $rule->max_books),
                'days' => max(1, $rule->loan_days),
                'extensions' => max(0, $rule->max_extensions),
                'rules' => $this->circulation->ruleSummary($member),
            ];

            $unpaidFine = $this->circulation->outstandingFineTotal($member);
            $overdueCount = $this->circulation->overdueLoanCount($member);
        }

        $activeLoan = null;
        $finePreview = null;

        if ($copy) {
            $copy->load(['book.category', 'book.collectionType']);

            $activeLoan = $copy->loans()
                ->active()
                ->with(['borrower.classroom', 'borrowedBy'])
                ->first();

            if ($activeLoan) {
                $finePreview = $this->fines->summary($activeLoan);
            }
        }

        $memberOptions = $includeMemberOptions
            ? User::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['name', 'username', 'nis_nip'])
                ->map(fn (User $user): array => [
                    'value' => $user->username,
                    'label' => trim($user->name).' — '.$user->username,
                ])
                ->values()
                ->all()
            : [];

        return [
            'memberOptions' => $memberOptions,
            'memberQuery' => $memberQuery,
            'codeQuery' => $codeQuery,
            'member' => $member,
            'memberCandidates' => $memberCandidates,
            'copy' => $copy,
            'copyCandidates' => $copyCandidates,
            'activeLoans' => $activeLoans,
            'quotas' => $quotas,
            'unpaidFine' => $unpaidFine,
            'overdueCount' => $overdueCount,
            'activeLoan' => $activeLoan,
            'finePreview' => $finePreview,
        ];
    }

    /**
     * @return array{0: User|null, 1: Collection<int, User>}
     */
    private function resolveMember(string $query, bool $selectExact = true): array
    {
        if ($selectExact) {
            $exact = User::query()
                ->where(fn ($builder) => $builder->where('username', $query)->orWhere('nis_nip', $query))
                ->first();

            if ($exact) {
                return [$exact, collect()];
            }
        }

        // Pencarian bebas selalu menampilkan kandidat — walau hanya satu —
        // supaya petugas memilih dengan sadar, bukan terpilih otomatis.
        $matches = User::query()
            ->with('classroom')
            ->where(function ($builder) use ($query): void {
                $builder->where('username', $query)
                    ->orWhere('nis_nip', $query)
                    ->orWhereLike('name', '%'.$query.'%');
            })
            ->orderByRaw('case when username = ? or nis_nip = ? then 0 else 1 end', [$query, $query])
            ->orderBy('name')
            ->limit(6)
            ->get();

        return [null, $matches];
    }

    /**
     * @return array{0: BookCopy|null, 1: Collection<int, BookCopy>}
     */
    private function resolveCopy(string $query): array
    {
        $code = strtoupper(trim($query));

        $exact = BookCopy::query()->where('inventory_code', $code)->first();

        if ($exact) {
            return [$exact, collect()];
        }

        $matches = BookCopy::query()
            ->with('book')
            ->whereLike('inventory_code', '%'.$code.'%')
            ->orderBy('inventory_code')
            ->limit(6)
            ->get();

        if ($matches->count() === 1) {
            return [$matches->first(), collect()];
        }

        return [null, $matches];
    }
}
