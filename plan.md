# Plan: SIP-Perpus — Sistem Manajemen Perpustakaan SMKN 1 Pogalan

> Status dokumen: rencana berjalan — M0, M1, M2 selesai; frontend **Inertia + Vue 3 (tanpa Blade)**.
> Basis kode saat ini: Laravel 13.43.0 + Inertia 3 + Vue 3.5 + Tailwind CSS 4 + Ziggy + SQLite.

---

## 1. Tujuan & Sasaran

Membangun aplikasi web pengelolaan perpustakaan sekolah yang dipakai sehari-hari oleh pustakawan,
petugas piket, dan (opsional) siswa/guru, dengan target:

1. **Sirkulasi cepat** — peminjaman & pengembalian < 15 detik per transaksi (barcode/scan + keyboard).
2. **Data inventaris akurat** — setiap eksemplar fisik buku punya kode unik dan status yang jelas.
3. **Tidak ada buku "hilang jejak"** — semua peminjaman tercatat, jatuh tempo terpantau, denda terhitung otomatis.
4. **Laporan siap pakai** — rekap harian/bulanan/tahunan untuk kepala sekolah & laporan BOS/akreditasi.
5. **Ringan & murah** — bisa jalan di hosting sekolah biasa (cPanel) tanpa server tambahan.

**Non-goal (fase awal):** e-book reader, OPAC berbasis MARC/SLIM, integrasi RFID, aplikasi mobile native.

---

## 2. Stack & Keputusan Teknis

| Aspek | Keputusan | Alasan |
|---|---|---|
| Framework | Laravel 13 (sudah ada) | Skeleton sudah siap |
| Tampilan | **Vue 3 SFC + Tailwind CSS 4** (tanpa Blade) | Seluruh halaman adalah komponen Vue; hanya `resources/views/app.blade.php` tersisa sebagai root template Inertia |
| Integrasi | **Inertia.js 3** (`inertiajs/inertia-laravel` + `@inertiajs/vue3`) | Navigasi ala SPA tanpa API terpisah; controller tetap Laravel, validasi & CSRF tetap di server |
| Routing JS | **Ziggy** (`tightenco/ziggy` + `ziggy-js`) | `route('nama')` tersedia di komponen Vue tanpa hardcode URL |
| Form | **`useForm`** Inertia | Submit, progress, dan error validasi otomatis; upload memakai `forceFormData` |
| Build | **Vite 8 + `@vitejs/plugin-vue`** | Kompilasi SFC; alias `@` → `resources/js` |
| Styling | Tailwind CSS 4 (`@theme` palet `brand-*`) | Token warna terpusat |
| Grafik | **Chart.js** (via npm) | Dashboard statistik |
| Build | Vite 8 (sudah ada) | Sudah terkonfigurasi |
| Auth | **Manual minimal** (login/logout, tanpa registrasi publik) | Lebih sedikit bagian yang tidak terpakai; siswa/staf dibuat oleh admin. Alternatif: Breeze (berat + membawa test) |
| Otorisasi | Enum `role` + `middleware` + `Policy` | 4 peran saja; `spatie/laravel-permission` berlebihan |
| Barcode | `picqer/php-barcode-generator` (Code128) | Cetak label eksemplar & kartu anggota |
| Scan di browser | `html5-qrcode` (kamera HP/tablet) | Petugas sering pakai HP; scanner USB bekerja sebagai keyboard |
| PDF | `barryvdh/laravel-dompdf` | Cetak kartu, label, laporan |
| Excel/CSV | Import CSV native; `phpoffice/phpspreadsheet` bila perlu `.xlsx` | Import data siswa & buku lama |
| Database | Dev: SQLite (sekarang) → **Produksi: MySQL 8 / MariaDB 10.6+** | Hosting sekolah umumnya MySQL |
| Pengujian | **Tidak ada automated test** (sesuai permintaan) | Diganti checklist QA manual (§12) |
| Bahasa | `id`, timezone `Asia/Jakarta`, format Rupiah & tanggal Indonesia | Konteks sekolah Indonesia |

**Catatan penting:** tanpa automated test, semua perubahan wajib melewati checklist QA manual
sebelum dianggap selesai. Ini risiko yang diterima secara sadar, bukan diabaikan.

---

## 3. Aktor & Hak Akses

| Peran | Deskripsi | Bisa |
|---|---|---|
| `admin` | Kepala perpustakaan / admin sistem | semua fitur + pengaturan + kelola akun petugas |
| `pustakawan` | Petugas perpustakaan | master data, sirkulasi, denda, laporan, cetak |
| `guru` | Guru/karyawan sebagai peminjam | katalog, riwayat pinjam sendiri, perpanjang |
| `siswa` | Siswa sebagai peminjam | katalog, riwayat pinjam sendiri, perpanjang |

Matriks ringkas:

| Fitur | admin | pustakawan | guru | siswa |
|---|:--:|:--:|:--:|:--:|
| Dashboard statistik | ✅ | ✅ | – | – |
| Master buku/eksemplar/kategori | ✅ | ✅ | – | – |
| Master anggota (siswa/guru/kelas/jurusan) | ✅ | ✅ | – | – |
| Sirkulasi (pinjam/kembali/perpanjang) | ✅ | ✅ | – | – |
| Denda & pembayaran | ✅ | ✅ | – | – |
| Laporan & export | ✅ | ✅ | – | – |
| Pengaturan sistem & akun | ✅ | – | – | – |
| Katalog publik | ✅ | ✅ | ✅ | ✅ |
| Riwayat & perpanjangan sendiri | ✅ | ✅ | ✅ | ✅ |

Kebijakan: `admin` & `pustakawan` tidak meminjam untuk diri sendiri lewat akun staf
(peminjaman staf dicatat sebagai anggota `guru` agar audit bersih) — *perlu konfirmasi*.

---

## 4. Model Data

Konvensi: tabel plural snake_case, semua tabel transaksi punya `timestamps`,
master data penting memakai `SoftDeletes`, uang bertipe `unsignedInteger` (rupiah tanpa desimal).

### 4.1 Master referensi
- **`settings`** — `key` (unik), `value`, `type` (`int|string|bool|json`), `group`.
  Menyimpan aturan yang bisa berubah tiap tahun: `loan.max_books_siswa`, `loan.max_books_guru`,
  `loan.days_siswa`, `loan.days_guru`, `fine.per_day`, `fine.max_multiplier`, `loan.max_extensions`.
- **`majors`** (jurusan) — `code`, `name`, `is_active`.
- **`classes`** (kelas) — `name` ("X TKJ 1"), `grade_level` (10/11/12), `major_id`, `is_active`.
  *Model dinamai `Classroom` karena `Class` kata kunci PHP.*
- **`categories`** — `code` (DDC 000–900 atau `FKS`/`REF`), `name`, `description`.
  Seed awal: 000 Karya Umum, 100 Filsafat & Psikologi, 200 Agama, 300 Ilmu Sosial, 400 Bahasa,
  500 Sains & Matematika, 600 Teknologi & Terapan, 700 Seni & Olahraga, 800 Sastra, 900 Sejarah & Geografi,
  Fiksi, Referensi, Paket Kejuruan.

### 4.2 Anggota
- **`users`** — satu tabel untuk akun & data anggota (skala ±1.500 baris, tidak perlu dipisah):
  `name`, `username` (unik, untuk login), `email` (nullable, unik), `password`,
  `role` (`admin|pustakawan|guru|siswa`), `nis_nip` (nullable, unik), `class_id` (nullable),
  `major_id` (nullable, untuk guru), `phone`, `photo_path`, `can_borrow` (bool), `is_active`,
  `last_login_at`.
  Login memakai `username` (NIS/NIP lebih mudah diingat siswa daripada email).
  **Tidak ada registrasi publik.** Password awal = tanggal lahir / NIS, wajib ganti saat login pertama
  (`must_change_password`).

### 4.3 Katalog
- **`books`** (bibliografi/judul) — `title`, `author`, `publisher`, `published_year`, `isbn` (nullable),
  `category_id`, `ddc_code` (nullable), `language`, `pages`, `synopsis`, `cover_path`,
  `edition`, `series`, `created_by`.
- **`book_copies`** (eksemplar fisik) — `book_id`, `inventory_code` (unik, kode yang ditempel/di-scan),
  `source` (`pembelian|bosp|hibah|droping`), `acquired_at`, `price`, `shelf_location`,
  `status` (`tersedia|dipinjam|rusak|hilang|dihapus`), `condition_note`.
  Format kode usulan: `{kode_kategori}-{tahun}-{urut}` → `600-2024-0001`.
  **Satu baris = satu buku fisik.** Ini kunci akurasi inventaris.

### 4.4 Sirkulasi
- **`loans`** — `code` (no. transaksi, mis. `PJM-20250101-0001`), `book_copy_id`, `user_id`,
  `borrowed_at`, `due_at`, `returned_at` (nullable), `extensions_count`,
  `status` (`dipinjam|dikembalikan|hilang`), `borrowed_by` (petugas), `returned_to` (petugas), `notes`.
  Status `terlambat` **tidak disimpan** — dihitung dari `due_at < now()` (accessor + query scope)
  agar tidak perlu cron untuk mengubah status.
- **`loan_extensions`** — `loan_id`, `previous_due_at`, `new_due_at`, `approved_by`, `created_at`
  (jejak audit perpanjangan).
- **`fines`** — `loan_id`, `user_id`, `type` (`terlambat|rusak|hilang`), `amount`, `paid_amount`
  (default 0, mendukung bayar sebagian), `paid_at`, `waived_reason`, `processed_by`.

### 4.5 Pendukung
- **`activity_logs`** — `user_id`, `action`, `subject_type`, `subject_id`, `description`, `ip`, `created_at`.
  Dipakai untuk menelusuri "siapa menghapus/mengubah apa".
- **`imports`** (fase 2) — log import CSV: `filename`, `type` (`siswa|buku`), `total`, `success`, `failed`.

### 4.6 Relasi inti
```
majors 1─n classes 1─n users
categories 1─n books 1─n book_copies 1─n loans n─1 users
loans 1─n fine          loans 1─n loan_extensions
```

---

## 5. Aturan Bisnis (default, perlu konfirmasi pustakawan)

| Aturan | Siswa | Guru/Karyawan |
|---|---|---|
| Maks. buku dipinjam | 3 eksemplar | 6 eksemplar |
| Lama pinjam | 7 hari | 14 hari |
| Perpanjangan | 1× (7 hari), hanya jika belum jatuh tempo | 2× (14 hari) |
| Denda keterlambatan | Rp500 / hari / eksemplar | Rp1.000 / hari / eksemplar |
| Batas maksimal denda | 100% harga buku (dari `book_copies.price`) | idem |

Aturan tambahan:
1. Tidak boleh meminjam bila masih ada pinjaman **terlambat** atau **denda belum lunas**.
2. Satu eksemplar hanya boleh punya **satu `loan` aktif** — dijaga `DB::transaction` +
   pengecekan ulang status `book_copies` di dalam transaksi (`lockForUpdate`).
3. Buku hilang → status eksemplar `hilang`, denda = harga buku, tidak bisa dikembalikan biasa.
4. Buku rusak saat kembali → catat di `fines.type = rusak` + ubah status eksemplar.
5. Pengembalian setelah jam operasional tetap dihitung tanggal aktual (tanpa pembulatan).
6. Semua perubahan status eksemplar hanya lewat sirkulasi atau aksi admin (tidak ada edit langsung bebas).

---

## 6. Halaman & Rute

```
/auth
  GET  /login                → form login (username + password)
  POST /login
  POST /logout

/staf (middleware: auth + role:admin,pustakawan)
  GET  /dashboard            → statistik hari ini, grafik 30 hari, daftar terlambat, stok rendah
  resource /buku
  GET  /buku/{book}/eksemplar        → daftar eksemplar + tambah/edit/hapus
  resource /kategori
  resource /jurusan
  resource /kelas
  resource /anggota          → filter per peran/kelas, import CSV, reset password, cetak kartu
  GET  /sirkulasi                      → meja sirkulasi (belum ada konteks)
  GET  /sirkulasi/anggota/{username}   → konteks anggota (deep-link, URL rapi)
  GET  /sirkulasi/eksemplar/{kode}     → konteks eksemplar
  GET  /sirkulasi/cari                 → JSON lookup (dipakai fetch)
  POST /sirkulasi/pinjam
  POST /sirkulasi/{loan}/kembali
  POST /sirkulasi/{loan}/perpanjang
  POST /sirkulasi/{loan}/hilang
  GET  /pinjaman             → daftar pinjaman (filter status, terlambat, anggota)
  GET  /denda                → daftar denda, aksi bayar/bebaskan
  GET  /laporan              → pilih periode + jenis laporan, preview
  GET  /laporan/{jenis}/pdf|excel
  GET  /pengaturan           (role: admin)
  GET  /log-aktivitas        (role: admin)

/publik
  GET  /katalog              → pencarian judul, filter kategori, status ketersediaan
  GET  /katalog/{book}       → detail + jumlah eksemplar tersedia

/ (akun siswa/guru)
  GET  /riwayat              → pinjaman aktif + riwayat + denda sendiri
  POST /riwayat/{loan}/perpanjang
  GET  /profil               → ubah password, foto
```

`/` → redirect ke `/katalog` untuk tamu, `/dashboard` atau `/riwayat` sesuai peran.

---

## 7. Struktur Direktori yang Direncanakan

```
app/
  Enums/            Role.php, CopyStatus.php, LoanStatus.php, FineType.php, BookSource.php
  Http/
    Controllers/    Auth/LoginController.php, DashboardController.php, BookController.php,
                    BookCopyController.php, CategoryController.php, MajorController.php,
                    ClassroomController.php, MemberController.php, CirculationController.php,
                    LoanController.php, FineController.php, ReportController.php,
                    SettingController.php, CatalogController.php, ProfileController.php
    Middleware/     EnsureRole.php
    Requests/       (FormRequest per form utama)
  Models/           User, Major, Classroom, Category, Book, BookCopy, Loan, LoanExtension,
                    Fine, Setting, ActivityLog
  Policies/         BookPolicy, BookCopyPolicy, MemberPolicy, LoanPolicy, FinePolicy
  Services/         CirculationService.php, FineCalculator.php, InventoryCodeGenerator.php,
                    LoanCodeGenerator.php, ReportService.php, CsvImporter.php
  Support/          helpers.php (formatRupiah, formatTanggal)
  Exports/          (fase 2, bila perlu xlsx)
resources/
  css/app.css          → @theme: warna brand, radius, shadow (scan Blade & *.vue)
  js/app.js            → createInertiaApp + plugin Vue + Ziggy
  js/shell.js          → state sidebar (bertahan antar navigasi)
  js/lib/format.js     → rupiah(), tanggal(), tanggalWaktu(), angka()
  js/Layouts/          → AppLayout.vue (sidebar/topbar/flash), AuthLayout.vue
  js/Components/
    Dropdown.vue, CopyForm.vue, FineActions.vue
    ui/                button, input, select, textarea, checkbox, card, badge, alert,
                       empty, page-header, pagination, icon
  js/Pages/
    Auth/Login, Dashboard, Profile/Edit, Error
    Majors/{Index,Form}, Classrooms/{Index,Form}, Categories/{Index,Form}
    Books/{Index,Form,Show}, Copies/{Index,Form}
    Members/{Index,Form}, Circulation/Index
    Loans/{Index,Show}, Fines/Index, Settings/Index
  views/app.blade.php  → satu-satunya file Blade: root template Inertia (@inertia, @vite, @routes)
routes/
  web.php, auth.php
```

**Konvensi frontend:** setiap halaman adalah komponen di `resources/js/Pages/{Modul}/{Aksi}.vue`.
Komponen UI dipakai ulang (`<Button variant="primary">`, `<Input v-model=… :error=…>`), tidak ada
class Tailwind yang di-copy antar halaman. Nama komponen harus sama dengan path `Inertia::render()`.

---

## 8. Roadmap Milestone

### M0 — Fondasi (½ hari) — ✅ SELESAI
- [x] `git init` + commit awal skeleton
- [x] `composer require laravel/boost --dev` + `php artisan boost:install --guidelines` (guideline proyek aktif di `AGENTS.md`)
- [x] `npm install` + Vue 3, Chart.js, html5-qrcode; `npm run build` sukses
- [x] Konfigurasi `.env` & `.env.example`: `APP_NAME`, `APP_LOCALE=id`,
      `APP_FAKER_LOCALE=id_ID`, `APP_TIMEZONE=Asia/Jakarta`
- [x] Terjemahan Indonesia: `lang/id/{validation,auth,passwords,pagination}.php`
- [x] Token desain `@theme` (palet `brand-*`) di `resources/css/app.css`
- [x] Komponen UI dasar (kini Vue): `Components/ui/{button,input,card,badge,alert,empty,icon}`
- [x] Layout: `Layouts/AppLayout.vue` (sidebar + topbar + dropdown pengguna) & `Layouts/AuthLayout.vue`
- [x] Halaman login (username/NIS/NIP + remember me, throttle 5/menit) & logout
- [x] `App\Enums\Role`, middleware `EnsureRole` (alias `role`), soft delete pengguna
- [x] Tabel + model `Setting` (cache otomatis) & helper `setting()`
- [x] Helper `formatRupiah()` & `formatTanggal()`
- [x] Seeder `SettingsSeeder` (16 kunci) + akun admin awal
- [x] Dashboard placeholder (sambutan, statistik bertanda “—”, status milestone, info akun)
- [x] `npm run build`, `php artisan view:cache`, `pint` — semua lolos
- **Verifikasi:** login `admin`/`password` → 302 ke `/dashboard`; kata sandi salah → pesan Indonesia;
  tamu ke `/dashboard` → redirect `/login`; ubah setting langsung tercermin di tampilan.

> **Catatan implementasi M0**
> - Skema `users` (username, role, NIS/NIP, is_active, dll.) dan tabel `settings` dikerjakan lebih awal
>   dari rencana karena login memakai username dan nama aplikasi dibaca dari setting.
> - `EnsureRole` sudah terdaftar tetapi **belum dipasang** di rute mana pun; pemasangan dilakukan di M1
>   bersamaan dengan munculnya area siswa/guru (sebelum itu semua pengguna berhak membuka dashboard).
> - Halaman ganti kata sandi belum ada (M1), sehingga `must_change_password` belum diaktifkan.
>   **Akun awal `admin`/`password` wajib diganti manual sebelum dipakai.**
> - Dua test contoh bawaan Laravel dihapus (sesuai keputusan tanpa automated test).

### M1 — Master Data (2–3 hari) — ✅ SELESAI
- [x] Migrasi + model: `majors`, `classes`, `categories`, `books`, `book_copies`, `activity_logs`
- [x] CRUD jurusan, kelas, kategori (kode DDC)
- [x] CRUD buku + upload sampul + CRUD eksemplar (auto-generate `inventory_code`)
- [x] CRUD anggota: buat akun, import CSV, reset sandi, aktif/nonaktif, hapus (soft delete)
- [x] Halaman profil + ganti kata sandi (`must_change_password` aktif)
- [x] Middleware `role:admin,pustakawan` pada seluruh rute staf (siswa → 403)
- [x] Pencarian & filter, pagination, empty state, konfirmasi hapus
- [x] `activity_logs` mencatat create/update/delete (termasuk aksi anggota & reset sandi)
- [x] `users.email` menjadi nullable (`username` sebagai kunci login)
- [x] Enum `CopyStatus`, `BookSource`; trait `LogsActivity`; `InventoryCodeGenerator`
- [x] Dashboard memakai angka nyata (judul, eksemplar aktif, anggota)
- **Verifikasi:** CRUD via HTTP 200/302; kode eksemplar otomatis `600-2026-0001` dan berlanjut
  `0002`; kode duplikat ditolak dengan pesan Indonesia; import CSV 2 masuk / 1 dilewati;
  siswa dipaksa ganti sandi (redirect `/profil`) dan ditolak 403 di rute staf.

> **Catatan implementasi M1**
> - Data jurusan/kelas **tidak** di-seed dengan data nyata (belum ada daftar dari sekolah);
>   semuanya diinput lewat UI. Factory tersedia untuk data contoh manual.
> - Import CSV memakai pembaca sederhana (header `nama, username, nis_nip, role, kelas, jurusan, telepon, email`),
>   maksimal 2.000 baris, baris gagal dilaporkan tanpa membatalkan baris lain.
> - Area siswa/guru (riwayat pinjam) belum ada — menyusul di M4; sementara akun siswa hanya
>   bisa membuka Dashboard dan Profil.
> - Log aktivitas sudah tercatat tetapi halaman `/log-aktivitas` baru dibuat di M5.

### M2 — Sirkulasi (3–4 hari) ← inti sistem — ✅ SELESAI
- [x] `CirculationService`: pinjam, kembali, perpanjang, tandai hilang (semua dalam `DB::transaction` + `lockForUpdate`)
- [x] Validasi aturan §5 memakai `settings` (bukan hardcode)
- [x] `FineCalculator`: denda berjalan & saat pengembalian, dibatasi % harga buku
- [x] `loans`, `loan_extensions`, `fines`; enum `LoanStatus`, `FineType`
- [x] Meja sirkulasi: cari anggota (nama/username/NIS) & scan kode eksemplar
- [x] Konteks tunggal: memakai anggota membuat kolom & panel eksemplar **benar-benar tersembunyi**
      (memakai `v-show` agar fokus mengetik tidak hilang); tombol “Cari eksemplar / Cari anggota”
      dan “Tutup” untuk beralih/mereset
- [x] URL rapi berbasis entitas: `/sirkulasi`, `/sirkulasi/anggota/{username}`,
      `/sirkulasi/eksemplar/{kode}` — tanpa query string di address bar. URL hanya berubah setelah
      konteks ter-resolve (bukan tiap ketikan), dan refresh/deep-link tetap bekerja
- [x] Kompatibilitas: URL lama `/sirkulasi?member=…` / `?code=…` di-redirect ke bentuk rapi
- [x] Filter daftar hanya mengirim parameter yang terisi (`cleanParams`), mis. `/buku` bukan
      `/buku?q=&category_id=&availability=`, dan `/buku?q=Coding` bila pencarian diisi;
      nilai default (`status=aktif` / `status=belum`) juga tidak ikut ditulis
- [x] Middleware `NormalizeEmptyQuery` membuang parameter kosong dari **semua** URL GET
      (mis. `/anggota?q=&role=&page=` → `/anggota`), termasuk tautan lama/bukaan manual
- [x] Tautan dari Detail Pinjaman langsung ke `/sirkulasi/eksemplar/{kode}` (tanpa redirect)
- [x] Redirect setelah aksi mengikuti konteks: pinjam dari panel anggota → `?member=`,
      pinjam/kembali dari panel eksemplar → `?code=`
- [x] Pencarian langsung (live lookup): tanpa tombol cari — debounce 350 ms, Enter dari barcode
      scanner langsung memproses, hasil dirender sebagai fragmen AJAX, URL tetap sinkron (`?member=`)
- [x] Kolom eksemplar otomatis fokus saat halaman dibuka; kandidat ganda ditampilkan untuk dipilih
- [x] Panel anggota: kuota, denda belum lunas, pinjaman aktif, perpanjangan, peminjaman baru
- [x] Panel eksemplar: status, peminjaman, pengembalian dengan opsi bayar/bebaskan denda, tandai hilang
- [x] Halaman pinjaman (filter status + ringkasan) & detail (riwayat perpanjangan, denda)
- [x] Halaman denda: filter jenis/status, pembayaran penuh atau sebagian, pembebasan dengan alasan
- [x] State eksemplar otomatis: `tersedia` ⇄ `dipinjam` → `hilang`
- [x] Dashboard: kartu “Sedang dipinjam” memakai angka nyata + jumlah terlambat
- **Verifikasi (HTTP end-to-end):** pinjam → eksemplar `dipinjam`, jatuh tempo +7 hari; pinjam eksemplar
  ganda ditolak; perpanjangan +7 hari lalu ditolak pada batas 1×; kembali terlambat 4 hari →
  denda Rp2.000 (4 × Rp500) belum dibayar; denda belum lunas memblokir pinjaman; setelah dibayar
  pinjaman berikutnya berhasil; pinjaman ke-4 ditolak “(3/3 eksemplar)”; pinjaman terlambat memblokir
  pinjaman baru; tandai hilang → eksemplar `hilang` + denda Rp50.000 (harga buku); semua halaman `200`.

> **Catatan implementasi M2**
> - `fine.per_day_*` dipakai per peran (`siswa`/`guru`); admin mengikuti tarif guru saat meminjam sendiri.
> - Denda dihitung per tanggal (kembali pada hari jatuh tempo = 0 hari).
> - Pembayaran denda mendukung nominal sebagian; status “Lunas” otomatis saat sisa 0.
> - Perpanjangan ditolak bila sudah terlambat atau kuota perpanjangan habis; riwayatnya tersimpan di `loan_extensions`.
> - Belum ada notifikasi/WA dan belum ada pembatalan pinjaman (mis. salah scan langsung batal) —
>   koreksi dilakukan lewat pengembalian atau admin.

### M3 — Dashboard & Laporan (2 hari)
- [ ] Dashboard: total judul/eksemplar/anggota, pinjam hari ini, kembali hari ini, terlambat, denda belum lunas
- [ ] Grafik Chart.js: peminjaman 30 hari terakhir, top 10 buku terpopuler, distribusi per kategori
- [ ] Laporan: sirkulasi per periode, buku terpopuler, anggota terlambat, inventaris per kategori,
      rekap denda, daftar buku rusak/hilang
- [ ] Export PDF (kop sekolah) & CSV; tampilan `print.blade.php` ramah printer
- **Selesai bila:** laporan bulan berjalan cocok dengan data uji manual.

### M4 — Cetak & Katalog Publik (1–2 hari)
- [ ] Kartu anggota (PDF, barcode NIS) + label barcode eksemplar (grid A4)
- [ ] Katalog publik `/katalog`: pencarian, filter kategori, badge ketersediaan, detail buku
- [ ] Halaman siswa/guru: riwayat pinjam + perpanjangan mandiri + status denda
- **Selesai bila:** barcode hasil cetak terbaca scanner dan cocok dengan data di sistem.

### M5 — Penyempurnaan (2 hari)
- [x] Pengaturan sistem — **dikerjakan lebih awal (sebelum M2)**: `/pengaturan`, khusus `admin`,
      16 kunci dalam 4 kelompok, pratinjau kode inventaris & perhitungan denda
- [ ] Log aktivitas (filter per user & tanggal)
- [ ] Dark mode opsional, aksesibilitas (label form, kontras, fokus keyboard), pesan error Indonesia
- [ ] Notifikasi jatuh tempo (opsional: badge dashboard dulu; email/WA fase lanjut)
- [ ] Backup: `php artisan backup` manual + panduan backup harian DB
- **Selesai bila:** checklist QA §12 lolos penuh.

### M6 — Deployment (1 hari)
- [ ] Siapkan MySQL, jalankan migrasi + seeder produksi
- [ ] `php artisan optimize` (config/route/view cache), `storage:link`, permission direktori
- [ ] Cron `schedule:run` (pengingat & pembersihan), queue driver `database` + worker atau `sync`
- [ ] HTTPS, `APP_DEBUG=false`, ganti password default, uji dari HP
- [ ] Dokumentasi singkat operasional (panduan pustakawan 1 halaman)
- **Selesai bila:** petugas bisa login & melakukan 1 siklus pinjam-kembali di server produksi.

**Estimasi total: ±12–15 hari kerja** (1 orang, tanpa automated test).

---

## 9. Kebutuhan Non-Fungsional

- **Performa:** semua daftar memakai pagination server-side; index pada `inventory_code`, `username`,
  `nis_nip`, `loans(status, due_at)`, `loans(user_id, returned_at)`, `book_copies(book_id, status)`.
  Target: daftar 20 baris < 300 ms pada 1.500 anggota / 5.000 eksemplar.
- **Keamanan:** CSRF (default), password bcrypt, rate limit login (5/menit), middleware role di semua
  rute staf, Policy pada setiap aksi mutasi, validasi upload (mime + ukuran), tidak ada registrasi publik,
  `APP_DEBUG=false` di produksi.
- **Audit:** `activity_logs` untuk mutasi data; `loans.borrowed_by`/`returned_to` untuk jejak petugas.
- **Reliabilitas data:** `SoftDeletes` pada `books`, `book_copies`, `users`; hapus permanen hanya admin.
- **Responsif:** meja sirkulasi nyaman di tablet 768px; katalog nyaman di HP 360px.
- **Aksesibilitas:** kontras AA, semua input punya `<label>`, navigasi keyboard untuk modal.
- **Lokalisasi:** seluruh UI Bahasa Indonesia; tanggal `d/m/Y`; Rupiah `Rp1.500`.
- **Backup:** dump DB harian (cron) + salinan folder `storage/app/public/covers`.

---

## 10. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| **Tanpa automated test** (permintaan) | Regresi diam-diam saat refactor | Checklist QA manual §12 wajib tiap milestone; logika inti (sirkulasi & denda) diisolasi di `Services` agar mudah diperiksa manual |
| Aturan denda/lama pinjam berubah tiap tahun | Hardcode → ubah kode | Semua aturan di tabel `settings` |
| Data lama perpustakaan masih di Excel | Migrasi manual lambat | Fitur import CSV (M1) + template kolom |
| Kesalahan ganda pinjam eksemplar sama | Data kotor | Transaksi DB + `lockForUpdate` + unique index pinjaman aktif |
| Hosting sekolah PHP < 8.3 | Aplikasi tidak jalan | Verifikasi versi PHP sebelum M6; opsi VPS kecil |
| Scanner tidak tersedia | Sirkulasi lambat | Input manual kode tetap jalan; kamera HP sebagai alternatif |
| Petugas lupa backup | Kehilangan data | Cron backup + panduan singkat |

---

## 11. Di Luar Lingkup (sengaja ditunda)

- Reservasi/antrian pinjam buku, notifikasi WhatsApp otomatis, integrasi Dapodik langsung.
- Denda bertingkat per jenis anggota, pembayaran online, e-money.
- Multi-perpustakaan / multi-sekolah, multi-bahasa.
- Aplikasi mobile native, PWA offline, RFID.
- Migrasi data otomatis dari SLiMS/Excel tanpa pemetaan manual.

---

## 12. Checklist QA Manual (pengganti automated test)

Dijalankan setiap akhir milestone, dicatat di `docs/qa-<milestone>.md`:

**Auth & akses**
- [ ] Login benar/salah, akun nonaktif ditolak, rate limit bekerja
- [ ] Siswa membuka `/staf/buku` → 403; tamu membuka `/dashboard` → redirect login

**Master data**
- [ ] Tambah/edit/hapus buku, cover tampil, hapus buku berelasi ditolak/di-soft-delete
- [ ] Kode eksemplar duplikat ditolak; auto-generate lanjut dari nomor terakhir
- [ ] Import CSV: baris valid masuk, baris rusak dilaporkan tanpa menggagalkan semua

**Sirkulasi (paling kritis)**
- [ ] Pinjam saat stok tersedia → eksemplar jadi `dipinjam`
- [ ] Pinjam buku yang sama 2× → transaksi kedua ditolak
- [ ] Pinjam melebihi batas → ditolak dengan pesan jelas
- [ ] Pinjam saat ada denda belum lunas → ditolak
- [ ] Kembali tepat waktu → tanpa denda; terlambat 3 hari → denda = 3 × tarif
- [ ] Perpanjangan saat belum jatuh tempo berhasil; saat terlambat ditolak
- [ ] Kembalikan buku hilang → status `hilang`, denda = harga buku
- [ ] Dua petugas mengembalikan transaksi yang sama bersamaan → tidak double

**Laporan & cetak**
- [ ] Angka laporan = hitung manual pada data uji
- [ ] PDF kop sekolah rapi, CSV terbuka benar di Excel
- [ ] Barcode hasil cetak terbaca scanner dan mencari data yang tepat

**UI & frontend (Inertia + Vue)**
- [ ] Tampil benar di 360px, 768px, 1440px
- [ ] Tidak ada teks Inggris tersisa, tidak ada error 500 di log
- [ ] Tidak ada error di konsol browser saat halaman dimuat
- [ ] Navigasi sidebar tidak memuat ulang halaman (header `X-Inertia` aktif)
- [ ] Form menampilkan error validasi dari server di field terkait
- [ ] Sidebar, dropdown, alert, panel impor, dan pencarian sirkulasi berfungsi setelah `npm run build`
- [ ] Halaman 404/403 tampil sebagai halaman aplikasi, bukan halaman error Laravel

---

## 13. Pertanyaan yang Perlu Dikonfirmasi Sebelum M2

1. **Aturan riil** perpustakaan: jumlah buku maksimal, lama pinjam, tarif denda (tabel §5 masih default).
2. **Warna & logo identitas SMKN 1 Pogalan** untuk token desain dan kop laporan.
3. Apakah **siswa/guru diberi akun login**, atau semua transaksi hanya lewat petugas?
4. **Daftar jurusan & format kelas** yang berlaku tahun ajaran ini (`X TKJ 1`, dst.).
5. **Perangkat**: apakah tersedia barcode scanner USB dan printer untuk kartu/label?
6. **Hosting**: cPanel sekolah, VPS, atau komputer lokal (XAMPP)? Versi PHP & MySQL-nya?
7. Apakah perlu **import data siswa dari Excel/Dapodik** saat go-live?
8. Perlu **notifikasi jatuh tempo** (WhatsApp/email) atau cukup pengumuman di dashboard?
9. Apakah sistem harus menyimpan **riwayat per tahun ajaran** (kenaikan kelas) atau cukup satu kondisi berjalan?

---

## 14. Urutan Eksekusi yang Disarankan

```
M0 fondasi ──► M1 master data ──► M2 sirkulasi ──► M3 laporan ──► M4 cetak/katalog ──► M5 polish ──► M6 deploy
                                      ▲
                          konfirmasi §13 sebelum mulai M2
```

Titik nilai tertinggi: **M2 (sirkulasi)** — di sinilah sistem dipakai harian, jadi kerjakan paling teliti.> **Migrasi frontend: Blade + Alpine → Inertia + Vue 3 (setelah M2)**
> - Dependensi: `inertiajs/inertia-laravel` (v3.7), `@inertiajs/vue3` (v3.11), `tightenco/ziggy`,
>   `@vitejs/plugin-vue`. `alpinejs` dilepas.
> - Semua controller mengembalikan `Inertia::render('Folder/Halaman', [...])`; tidak ada `view()` lagi.
> - `HandleInertiaRequests` membagikan `app`, `auth.user`, `nav` (menu tersaring peran), dan `flash`
>   (`status`, `import_errors`) ke setiap halaman.
> - `resources/views/` tinggal `app.blade.php` (root template wajib Inertia). Seluruh UI lain adalah
>   komponen Vue di `resources/js/Pages`.
> - `bootstrap/app.php` merender halaman `Error.vue` untuk 403/404/419/429/500/503, baik kunjungan
>   Inertia maupun muat penuh.
> - Endpoint `GET /sirkulasi/cari` kini mengembalikan **JSON** (bukan fragmen HTML) dan dikonsumsi
>   meja sirkulasi di Vue (debounce 350 ms, Enter dari scanner, `AbortController`).
> - Verifikasi Chromium headless + puppeteer: **22/22** skenario navigasi/halaman/form lolos dan
>   **8/9** skenario alur sirkulasi lolos (1 cek tes tidak relevan karena panel eksemplar tidak
>   ditampilkan setelah redirect), tanpa error konsol.

### M1 — Master Data (2–3 hari) — ✅ SELESAI
- [x] Migrasi + model: `majors`, `classes`, `categories`, `books`, `book_copies`, `activity_logs`
- [x] CRUD jurusan, kelas, kategori (kode DDC)
- [x] CRUD buku + upload sampul + CRUD eksemplar (auto-generate `inventory_code`)
- [x] CRUD anggota: buat akun, import CSV, reset sandi, aktif/nonaktif, hapus (soft delete)
- [x] Halaman profil + ganti kata sandi (`must_change_password` aktif)
- [x] Middleware `role:admin,pustakawan` pada seluruh rute staf (siswa → 403)
- [x] Pencarian & filter, pagination, empty state, konfirmasi hapus
- [x] `activity_logs` mencatat create/update/delete (termasuk aksi anggota & reset sandi)
- [x] `users.email` menjadi nullable (`username` sebagai kunci login)
- [x] Enum `CopyStatus`, `BookSource`; trait `LogsActivity`; `InventoryCodeGenerator`
- [x] Dashboard memakai angka nyata (judul, eksemplar aktif, anggota)
- **Verifikasi:** CRUD via HTTP 200/302; kode eksemplar otomatis `600-2026-0001` dan berlanjut
  `0002`; kode duplikat ditolak dengan pesan Indonesia; import CSV 2 masuk / 1 dilewati;
  siswa dipaksa ganti sandi (redirect `/profil`) dan ditolak 403 di rute staf.

> **Catatan implementasi M1**
> - Data jurusan/kelas **tidak** di-seed dengan data nyata (belum ada daftar dari sekolah);
>   semuanya diinput lewat UI. Factory tersedia untuk data contoh manual.
> - Import CSV memakai pembaca sederhana (header `nama, username, nis_nip, role, kelas, jurusan, telepon, email`),
>   maksimal 2.000 baris, baris gagal dilaporkan tanpa membatalkan baris lain.
> - Area siswa/guru (riwayat pinjam) belum ada — menyusul di M4; sementara akun siswa hanya
>   bisa membuka Dashboard dan Profil.
> - Log aktivitas sudah tercatat tetapi halaman `/log-aktivitas` baru dibuat di M5.

### M2 — Sirkulasi (3–4 hari) ← inti sistem — ✅ SELESAI
- [x] `CirculationService`: pinjam, kembali, perpanjang, tandai hilang (semua dalam `DB::transaction` + `lockForUpdate`)
- [x] Validasi aturan §5 memakai `settings` (bukan hardcode)
- [x] `FineCalculator`: denda berjalan & saat pengembalian, dibatasi % harga buku
- [x] `loans`, `loan_extensions`, `fines`; enum `LoanStatus`, `FineType`
- [x] Meja sirkulasi: cari anggota (nama/username/NIS) & scan kode eksemplar
- [x] Konteks tunggal: memakai anggota membuat kolom & panel eksemplar **benar-benar tersembunyi**
      (memakai `v-show` agar fokus mengetik tidak hilang); tombol “Cari eksemplar / Cari anggota”
      dan “Tutup” untuk beralih/mereset
- [x] URL rapi berbasis entitas: `/sirkulasi`, `/sirkulasi/anggota/{username}`,
      `/sirkulasi/eksemplar/{kode}` — tanpa query string di address bar. URL hanya berubah setelah
      konteks ter-resolve (bukan tiap ketikan), dan refresh/deep-link tetap bekerja
- [x] Kompatibilitas: URL lama `/sirkulasi?member=…` / `?code=…` di-redirect ke bentuk rapi
- [x] Filter daftar hanya mengirim parameter yang terisi (`cleanParams`), mis. `/buku` bukan
      `/buku?q=&category_id=&availability=`, dan `/buku?q=Coding` bila pencarian diisi;
      nilai default (`status=aktif` / `status=belum`) juga tidak ikut ditulis
- [x] Middleware `NormalizeEmptyQuery` membuang parameter kosong dari **semua** URL GET
      (mis. `/anggota?q=&role=&page=` → `/anggota`), termasuk tautan lama/bukaan manual
- [x] Tautan dari Detail Pinjaman langsung ke `/sirkulasi/eksemplar/{kode}` (tanpa redirect)
- [x] Redirect setelah aksi mengikuti konteks: pinjam dari panel anggota → `?member=`,
      pinjam/kembali dari panel eksemplar → `?code=`
- [x] Pencarian langsung (live lookup): tanpa tombol cari — debounce 350 ms, Enter dari barcode
      scanner langsung memproses, hasil dirender sebagai fragmen AJAX, URL tetap sinkron (`?member=`)
- [x] Kolom eksemplar otomatis fokus saat halaman dibuka; kandidat ganda ditampilkan untuk dipilih
- [x] Panel anggota: kuota, denda belum lunas, pinjaman aktif, perpanjangan, peminjaman baru
- [x] Panel eksemplar: status, peminjaman, pengembalian dengan opsi bayar/bebaskan denda, tandai hilang
- [x] Halaman pinjaman (filter status + ringkasan) & detail (riwayat perpanjangan, denda)
- [x] Halaman denda: filter jenis/status, pembayaran penuh atau sebagian, pembebasan dengan alasan
- [x] State eksemplar otomatis: `tersedia` ⇄ `dipinjam` → `hilang`
- [x] Dashboard: kartu “Sedang dipinjam” memakai angka nyata + jumlah terlambat
- **Verifikasi (HTTP end-to-end):** pinjam → eksemplar `dipinjam`, jatuh tempo +7 hari; pinjam eksemplar
  ganda ditolak; perpanjangan +7 hari lalu ditolak pada batas 1×; kembali terlambat 4 hari →
  denda Rp2.000 (4 × Rp500) belum dibayar; denda belum lunas memblokir pinjaman; setelah dibayar
  pinjaman berikutnya berhasil; pinjaman ke-4 ditolak “(3/3 eksemplar)”; pinjaman terlambat memblokir
  pinjaman baru; tandai hilang → eksemplar `hilang` + denda Rp50.000 (harga buku); semua halaman `200`.

> **Catatan implementasi M2**
> - `fine.per_day_*` dipakai per peran (`siswa`/`guru`); admin mengikuti tarif guru saat meminjam sendiri.
> - Denda dihitung per tanggal (kembali pada hari jatuh tempo = 0 hari).
> - Pembayaran denda mendukung nominal sebagian; status “Lunas” otomatis saat sisa 0.
> - Perpanjangan ditolak bila sudah terlambat atau kuota perpanjangan habis; riwayatnya tersimpan di `loan_extensions`.
> - Belum ada notifikasi/WA dan belum ada pembatalan pinjaman (mis. salah scan langsung batal) —
>   koreksi dilakukan lewat pengembalian atau admin.

### M3 — Dashboard & Laporan (2 hari)
- [ ] Dashboard: total judul/eksemplar/anggota, pinjam hari ini, kembali hari ini, terlambat, denda belum lunas
- [ ] Grafik Chart.js: peminjaman 30 hari terakhir, top 10 buku terpopuler, distribusi per kategori
- [ ] Laporan: sirkulasi per periode, buku terpopuler, anggota terlambat, inventaris per kategori,
      rekap denda, daftar buku rusak/hilang
- [ ] Export PDF (kop sekolah) & CSV; tampilan `print.blade.php` ramah printer
- **Selesai bila:** laporan bulan berjalan cocok dengan data uji manual.

### M4 — Cetak & Katalog Publik (1–2 hari)
- [ ] Kartu anggota (PDF, barcode NIS) + label barcode eksemplar (grid A4)
- [ ] Katalog publik `/katalog`: pencarian, filter kategori, badge ketersediaan, detail buku
- [ ] Halaman siswa/guru: riwayat pinjam + perpanjangan mandiri + status denda
- **Selesai bila:** barcode hasil cetak terbaca scanner dan cocok dengan data di sistem.

### M5 — Penyempurnaan (2 hari)
- [x] Pengaturan sistem — **dikerjakan lebih awal (sebelum M2)**: `/pengaturan`, khusus `admin`,
      16 kunci dalam 4 kelompok, pratinjau kode inventaris & perhitungan denda
- [ ] Log aktivitas (filter per user & tanggal)
- [ ] Dark mode opsional, aksesibilitas (label form, kontras, fokus keyboard), pesan error Indonesia
- [ ] Notifikasi jatuh tempo (opsional: badge dashboard dulu; email/WA fase lanjut)
- [ ] Backup: `php artisan backup` manual + panduan backup harian DB
- **Selesai bila:** checklist QA §12 lolos penuh.

### M6 — Deployment (1 hari)
- [ ] Siapkan MySQL, jalankan migrasi + seeder produksi
- [ ] `php artisan optimize` (config/route/view cache), `storage:link`, permission direktori
- [ ] Cron `schedule:run` (pengingat & pembersihan), queue driver `database` + worker atau `sync`
- [ ] HTTPS, `APP_DEBUG=false`, ganti password default, uji dari HP
- [ ] Dokumentasi singkat operasional (panduan pustakawan 1 halaman)
- **Selesai bila:** petugas bisa login & melakukan 1 siklus pinjam-kembali di server produksi.

**Estimasi total: ±12–15 hari kerja** (1 orang, tanpa automated test).

---

## 9. Kebutuhan Non-Fungsional

- **Performa:** semua daftar memakai pagination server-side; index pada `inventory_code`, `username`,
  `nis_nip`, `loans(status, due_at)`, `loans(user_id, returned_at)`, `book_copies(book_id, status)`.
  Target: daftar 20 baris < 300 ms pada 1.500 anggota / 5.000 eksemplar.
- **Keamanan:** CSRF (default), password bcrypt, rate limit login (5/menit), middleware role di semua
  rute staf, Policy pada setiap aksi mutasi, validasi upload (mime + ukuran), tidak ada registrasi publik,
  `APP_DEBUG=false` di produksi.
- **Audit:** `activity_logs` untuk mutasi data; `loans.borrowed_by`/`returned_to` untuk jejak petugas.
- **Reliabilitas data:** `SoftDeletes` pada `books`, `book_copies`, `users`; hapus permanen hanya admin.
- **Responsif:** meja sirkulasi nyaman di tablet 768px; katalog nyaman di HP 360px.
- **Aksesibilitas:** kontras AA, semua input punya `<label>`, navigasi keyboard untuk modal.
- **Lokalisasi:** seluruh UI Bahasa Indonesia; tanggal `d/m/Y`; Rupiah `Rp1.500`.
- **Backup:** dump DB harian (cron) + salinan folder `storage/app/public/covers`.

---

## 10. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| **Tanpa automated test** (permintaan) | Regresi diam-diam saat refactor | Checklist QA manual §12 wajib tiap milestone; logika inti (sirkulasi & denda) diisolasi di `Services` agar mudah diperiksa manual |
| Aturan denda/lama pinjam berubah tiap tahun | Hardcode → ubah kode | Semua aturan di tabel `settings` |
| Data lama perpustakaan masih di Excel | Migrasi manual lambat | Fitur import CSV (M1) + template kolom |
| Kesalahan ganda pinjam eksemplar sama | Data kotor | Transaksi DB + `lockForUpdate` + unique index pinjaman aktif |
| Hosting sekolah PHP < 8.3 | Aplikasi tidak jalan | Verifikasi versi PHP sebelum M6; opsi VPS kecil |
| Scanner tidak tersedia | Sirkulasi lambat | Input manual kode tetap jalan; kamera HP sebagai alternatif |
| Petugas lupa backup | Kehilangan data | Cron backup + panduan singkat |

---

## 11. Di Luar Lingkup (sengaja ditunda)

- Reservasi/antrian pinjam buku, notifikasi WhatsApp otomatis, integrasi Dapodik langsung.
- Denda bertingkat per jenis anggota, pembayaran online, e-money.
- Multi-perpustakaan / multi-sekolah, multi-bahasa.
- Aplikasi mobile native, PWA offline, RFID.
- Migrasi data otomatis dari SLiMS/Excel tanpa pemetaan manual.

---

## 12. Checklist QA Manual (pengganti automated test)

Dijalankan setiap akhir milestone, dicatat di `docs/qa-<milestone>.md`:

**Auth & akses**
- [ ] Login benar/salah, akun nonaktif ditolak, rate limit bekerja
- [ ] Siswa membuka `/staf/buku` → 403; tamu membuka `/dashboard` → redirect login

**Master data**
- [ ] Tambah/edit/hapus buku, cover tampil, hapus buku berelasi ditolak/di-soft-delete
- [ ] Kode eksemplar duplikat ditolak; auto-generate lanjut dari nomor terakhir
- [ ] Import CSV: baris valid masuk, baris rusak dilaporkan tanpa menggagalkan semua

**Sirkulasi (paling kritis)**
- [ ] Pinjam saat stok tersedia → eksemplar jadi `dipinjam`
- [ ] Pinjam buku yang sama 2× → transaksi kedua ditolak
- [ ] Pinjam melebihi batas → ditolak dengan pesan jelas
- [ ] Pinjam saat ada denda belum lunas → ditolak
- [ ] Kembali tepat waktu → tanpa denda; terlambat 3 hari → denda = 3 × tarif
- [ ] Perpanjangan saat belum jatuh tempo berhasil; saat terlambat ditolak
- [ ] Kembalikan buku hilang → status `hilang`, denda = harga buku
- [ ] Dua petugas mengembalikan transaksi yang sama bersamaan → tidak double

**Laporan & cetak**
- [ ] Angka laporan = hitung manual pada data uji
- [ ] PDF kop sekolah rapi, CSV terbuka benar di Excel
- [ ] Barcode hasil cetak terbaca scanner dan mencari data yang tepat

**UI & frontend (Inertia + Vue)**
- [ ] Tampil benar di 360px, 768px, 1440px
- [ ] Tidak ada teks Inggris tersisa, tidak ada error 500 di log
- [ ] Tidak ada error di konsol browser saat halaman dimuat
- [ ] Navigasi sidebar tidak memuat ulang halaman (header `X-Inertia` aktif)
- [ ] Form menampilkan error validasi dari server di field terkait
- [ ] Sidebar, dropdown, alert, panel impor, dan pencarian sirkulasi berfungsi setelah `npm run build`
- [ ] Halaman 404/403 tampil sebagai halaman aplikasi, bukan halaman error Laravel

---

## 13. Pertanyaan yang Perlu Dikonfirmasi Sebelum M2

1. **Aturan riil** perpustakaan: jumlah buku maksimal, lama pinjam, tarif denda (tabel §5 masih default).
2. **Warna & logo identitas SMKN 1 Pogalan** untuk token desain dan kop laporan.
3. Apakah **siswa/guru diberi akun login**, atau semua transaksi hanya lewat petugas?
4. **Daftar jurusan & format kelas** yang berlaku tahun ajaran ini (`X TKJ 1`, dst.).
5. **Perangkat**: apakah tersedia barcode scanner USB dan printer untuk kartu/label?
6. **Hosting**: cPanel sekolah, VPS, atau komputer lokal (XAMPP)? Versi PHP & MySQL-nya?
7. Apakah perlu **import data siswa dari Excel/Dapodik** saat go-live?
8. Perlu **notifikasi jatuh tempo** (WhatsApp/email) atau cukup pengumuman di dashboard?
9. Apakah sistem harus menyimpan **riwayat per tahun ajaran** (kenaikan kelas) atau cukup satu kondisi berjalan?

---

## 14. Urutan Eksekusi yang Disarankan

```
M0 fondasi ──► M1 master data ──► M2 sirkulasi ──► M3 laporan ──► M4 cetak/katalog ──► M5 polish ──► M6 deploy
                                      ▲
                          konfirmasi §13 sebelum mulai M2
```

Titik nilai tertinggi: **M2 (sirkulasi)** — di sinilah sistem dipakai harian, jadi kerjakan paling teliti.
