<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $days = collect(range(29, 0))->map(fn (int $offset) => today()->subDays($offset));

        $dailyCounts = Loan::query()
            ->where('borrowed_at', '>=', today()->subDays(29)->startOfDay())
            ->selectRaw('date(borrowed_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $popular = DB::table('loans')
            ->join('book_copies', 'loans.book_copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->whereNull('books.deleted_at')
            ->groupBy('books.id', 'books.title')
            ->selectRaw('books.id as id, books.title as title, count(*) as total')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $categories = DB::table('categories')
            ->whereIn('categories.code', array_map('strval', array_keys(Category::DDC_CLASSES)))
            ->leftJoin('books', function ($join): void {
                $join->on('books.category_id', '=', 'categories.id')->whereNull('books.deleted_at');
            })
            ->leftJoin('book_copies', function ($join): void {
                $join->on('book_copies.book_id', '=', 'books.id')->whereNull('book_copies.deleted_at');
            })
            ->groupBy('categories.id', 'categories.code')
            ->selectRaw('categories.id as id, categories.code as code, count(book_copies.id) as total')
            ->orderBy('categories.code')
            ->get();

        $overdueLoans = Loan::query()
            ->overdue()
            ->with(['borrower', 'copy:id,inventory_code', 'copy.book:id,title'])
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'overdueLoans' => $overdueLoans,
            'charts' => [
                'daily' => [
                    'labels' => $days->map(fn ($day) => $day->translatedFormat('d M'))->all(),
                    'values' => $days->map(fn ($day) => (int) ($dailyCounts[$day->toDateString()] ?? 0))->all(),
                ],
                'popular' => [
                    'labels' => $popular->pluck('title')->all(),
                    'links' => $popular->map(fn ($book) => route('books.show', $book->id))->all(),
                    'values' => $popular->pluck('total')->map(fn ($value) => (int) $value)->all(),
                ],
                'categories' => [
                    'labels' => $categories->pluck('code')->all(),
                    'links' => $categories->map(fn ($category) => route('books.index', ['category_id' => $category->id]))->all(),
                    'values' => $categories->pluck('total')->map(fn ($value) => (int) $value)->all(),
                ],
            ],
            'stats' => [
                [
                    'label' => 'Judul buku',
                    'value' => Book::query()->count(),
                    'icon' => 'book',
                    'hint' => 'Katalog',
                    'href' => route('books.index'),
                ],
                [
                    'label' => 'Eksemplar aktif',
                    'value' => BookCopy::query()->countedAsStock()->count(),
                    'icon' => 'list',
                    'hint' => 'Tersedia + dipinjam',
                    'href' => route('books.index'),
                ],
                [
                    'label' => 'Anggota',
                    'value' => User::query()->whereIn('role', [Role::Siswa, Role::Guru])->count(),
                    'icon' => 'users',
                    'hint' => 'Siswa & guru',
                    'href' => route('members.index'),
                ],
                [
                    'label' => 'Sedang dipinjam',
                    'value' => Loan::query()->active()->count(),
                    'icon' => 'swap',
                    'hint' => Loan::query()->overdue()->count().' terlambat',
                    'href' => route('loans.index'),
                ],
            ],
        ]);
    }
}
