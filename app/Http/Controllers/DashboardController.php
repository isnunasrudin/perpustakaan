<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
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
        ];

        return view('dashboard', ['stats' => $stats]);
    }
}
