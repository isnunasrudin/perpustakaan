<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\BookLabelController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CirculationController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanRuleController;
use App\Http\Controllers\MajorController;
use App\Http\Controllers\MemberCardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MyLoanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    if ($user === null) {
        return redirect()->route('catalog.index');
    }

    return redirect($user->isStaff() ? route('dashboard') : route('my.loans'));
})->name('home');

Route::get('katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('katalog/{book}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->middleware('role:admin,pustakawan')
        ->name('dashboard');

    Route::get('riwayat', [MyLoanController::class, 'index'])->name('my.loans');
    Route::post('riwayat/{loan}/perpanjang', [MyLoanController::class, 'extend'])->name('my.loans.extend');

    Route::get('profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('role:admin,pustakawan')->group(function () {
        Route::resource('jurusan', MajorController::class)
            ->parameters(['jurusan' => 'major'])
            ->names('majors')
            ->except('show');

        Route::patch('kelas/{classroom}/arah', [ClassroomController::class, 'updatePromotion'])->name('classrooms.promotion');
        Route::post('kelas/naik-kelas-massal', [ClassroomController::class, 'promoteAll'])->name('classrooms.promote-all');
        Route::post('kelas/{classroom}/naik-kelas', [ClassroomController::class, 'promote'])->name('classrooms.promote');

        Route::resource('kelas', ClassroomController::class)
            ->parameters(['kelas' => 'classroom'])
            ->names('classrooms')
            ->except('show');

        Route::resource('kategori', CategoryController::class)
            ->parameters(['kategori' => 'category'])
            ->names('categories')
            ->except('show');

        Route::get('buku/impor/template', [BookController::class, 'importTemplate'])->name('books.import.template');
        Route::post('buku/impor/preview', [BookController::class, 'preview'])->name('books.import.preview');
        Route::post('buku/impor', [BookController::class, 'import'])->name('books.import');

        Route::post('buku/saran-subjek', [BookController::class, 'suggestSubjects'])->name('books.subjects.suggest');

        Route::resource('buku', BookController::class)
            ->parameters(['buku' => 'book'])
            ->names('books');

        Route::prefix('buku/{book}/eksemplar')->name('copies.')->group(function () {
            Route::get('/', [BookCopyController::class, 'index'])->name('index');
            Route::post('/', [BookCopyController::class, 'store'])->name('store');
            Route::post('massal', [BookCopyController::class, 'bulkStore'])->name('bulk');
            Route::get('{copy}/edit', [BookCopyController::class, 'edit'])->name('edit');
            Route::put('{copy}', [BookCopyController::class, 'update'])->name('update');
            Route::delete('{copy}', [BookCopyController::class, 'destroy'])->name('destroy');
        });

        Route::resource('anggota', MemberController::class)
            ->parameters(['anggota' => 'member'])
            ->names('members')
            ->except('show');

        Route::get('anggota/impor/template', [MemberController::class, 'importTemplate'])->name('members.import.template');
        Route::post('anggota/impor/preview', [MemberController::class, 'preview'])->name('members.import.preview');
        Route::post('anggota/impor', [MemberController::class, 'import'])->name('members.import');
        Route::patch('anggota/{member}/aktif', [MemberController::class, 'toggleActive'])->name('members.toggle-active');
        Route::post('anggota/{member}/reset-sandi', [MemberController::class, 'resetPassword'])->name('members.reset-password');
        Route::post('anggota/{member}/alumni', [AlumniController::class, 'transfer'])->name('alumni.transfer');

        Route::get('alumni', [AlumniController::class, 'index'])->name('alumni.index');
        Route::post('alumni/transfer-kelas', [AlumniController::class, 'bulk'])->name('alumni.bulk');
        Route::get('alumni/{alumnus}', [AlumniController::class, 'show'])->name('alumni.show');

        Route::get('sirkulasi', [CirculationController::class, 'index'])->name('circulation.index');
        Route::get('sirkulasi/cari', [CirculationController::class, 'lookup'])->name('circulation.lookup');
        Route::get('sirkulasi/anggota/{member}', [CirculationController::class, 'member'])->name('circulation.member');
        Route::get('sirkulasi/eksemplar/{code}', [CirculationController::class, 'copy'])->name('circulation.copy');
        Route::post('sirkulasi/pinjam', [CirculationController::class, 'store'])->name('circulation.store');
        Route::post('sirkulasi/{loan}/kembali', [CirculationController::class, 'returnBook'])->name('circulation.return');
        Route::post('sirkulasi/{loan}/perpanjang', [CirculationController::class, 'extend'])->name('circulation.extend');
        Route::post('sirkulasi/{loan}/hilang', [CirculationController::class, 'markLost'])->name('circulation.lost');

        Route::get('pinjaman', [LoanController::class, 'index'])->name('loans.index');
        Route::get('pinjaman/{loan}', [LoanController::class, 'show'])->name('loans.show');

        Route::get('cetak/kartu', [MemberCardController::class, 'index'])->name('print.cards');
        Route::get('cetak/label/{book}', [BookLabelController::class, 'show'])->name('print.labels');

        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/csv', [ReportController::class, 'export'])->name('reports.export');
        Route::get('laporan/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

        Route::get('denda', [FineController::class, 'index'])->name('fines.index');
        Route::post('denda/{fine}/bayar', [FineController::class, 'pay'])->name('fines.pay');
        Route::post('denda/{fine}/bebaskan', [FineController::class, 'waive'])->name('fines.waive');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('users', MemberController::class)
            ->parameters(['users' => 'member'])
            ->except('show');
        Route::patch('users/{member}/aktif', [MemberController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('users/{member}/reset-sandi', [MemberController::class, 'resetPassword'])->name('users.reset-password');

        Route::resource('aturan-pinjam', LoanRuleController::class)
            ->parameters(['aturan-pinjam' => 'rule'])
            ->names('rules')
            ->except('show');

        Route::get('pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::post('pengaturan/backup', [SettingController::class, 'backup'])->name('settings.backup');
        Route::get('log-aktivitas', [ActivityLogController::class, 'index'])->name('logs.index');
    });
});

require __DIR__.'/auth.php';
