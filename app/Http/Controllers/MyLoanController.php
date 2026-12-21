<?php

namespace App\Http\Controllers;

use App\Exceptions\CirculationException;
use App\Models\Loan;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyLoanController extends Controller
{
    public function __construct(private readonly CirculationService $circulation) {}

    /**
     * Area anggota: pinjaman aktif, riwayat, dan denda milik sendiri.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $active = $user->loans()
            ->active()
            ->with('copy.book:id,title,category_id,collection_type_id')
            ->orderBy('due_at')
            ->orderBy('id')
            ->paginate(15, ['*'], 'active_page')
            ->withQueryString();

        $active->getCollection()->each(function (Loan $loan) use ($user): void {
            $loan->setAttribute(
                'max_extensions',
                $this->circulation->ruleFor($user, $loan->copy?->book?->category_id, $loan->copy?->book?->collection_type_id)->max_extensions,
            );
        });

        $rule = $this->circulation->defaultRule($user);

        $history = $user->loans()
            ->whereIn('status', ['dikembalikan', 'hilang'])
            ->with('copy.book:id,title')
            ->orderByDesc('borrowed_at')
            ->paginate(10)
            ->withQueryString();

        $fines = $user->fines()
            ->with('loan:id,code')
            ->latest('id')
            ->paginate(15, ['*'], 'fines_page')
            ->withQueryString();

        return Inertia::render('My/History', [
            'active' => $active,
            'history' => $history,
            'fines' => $fines,
            'quotas' => [
                'active' => $active->total(),
                'max' => max(1, $rule->max_books),
                'days' => max(1, $rule->loan_days),
                'extensions' => max(0, $rule->max_extensions),
            ],
            'unpaidFine' => $this->circulation->outstandingFineTotal($user),
            'overdueCount' => $this->circulation->overdueLoanCount($user),
        ]);
    }

    /**
     * Perpanjangan mandiri untuk pinjaman milik sendiri.
     */
    public function extend(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($loan->borrower_type === User::class && $loan->borrower_id === $request->user()->id, 403);

        try {
            $updated = $this->circulation->extend($loan, $request->user());
        } catch (CirculationException $exception) {
            return back()->withErrors(['loan' => $exception->getMessage()]);
        }

        return back()->with('status', 'Perpanjangan berhasil. Jatuh tempo baru '.formatTanggal($updated->due_at).'.');
    }
}
