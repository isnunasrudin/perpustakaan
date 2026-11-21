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
| Tipografi | **Inter** (400/500/600/700) via Bunny fonts + `laravel-vite-plugin/fonts` | Keterbacaan lebih baik di tabel & form; di-`preload` otomatis |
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
  Hanya untuk identitas aplikasi (nama, sekolah, tahun ajaran, kepala sekolah/pustakawan)
  dan penomoran inventaris. Aturan sirkulasi **tidak lagi** di sini — lihat `loan_rules`.
- **`majors`** (jurusan) — `code`, `name`, `is_active`.
- **`classes`** (kelas) — `name` ("X TKJ 1"), `grade_level` (10/11/12), `major_id`, `is_active`,
  `promotion_action` (`none|class|graduate`), `promotion_target_id` (kelas tujuan naik kelas).
  *Model dinamai `Classroom` karena `Class` kata kunci PHP.*
- **`categories`** — `code` (DDC 000–900 atau `FKS`/`REF`), `name`, `description`.
  Seed awal: 000 Karya Umum, 100 Filsafat & Psikologi, 200 Agama, 300 Ilmu Sosial, 400 Bahasa,
  500 Sains & Matematika, 600 Teknologi & Terapan, 700 Seni & Olahraga, 800 Sastra, 900 Sejarah & Geografi,
  Fiksi (`FKS`), Referensi (`REF`), **Buku Paket (`PKT`)**, **Paket Kejuruan (`PKK`)**.
  **Kategori = subjek/kelompok koleksi** (dipakai untuk nomor panggil bila DDC kosong dan untuk aturan pinjam).
  **GMD = bentuk/media** (`teks`, `gambar bergerak`, `rekaman suara`, `kartografis`, `sumber elektronik`,
  `benda tiga dimensi`, `tanpa media`) — enum `App\Enums\Gmd`, tidak memengaruhi aturan pinjam.
- **`loan_rules`** — aturan sirkulasi **many-to-many peran × kategori**:
  `role` (`siswa|guru`), `category_id` (nullable = bawaan semua kategori), `max_books`, `loan_days`,
  `max_extensions`, `fine_per_day`, `fine_max_percent`, `is_active`.
  Satu kombinasi peran+kategori hanya boleh punya satu aturan (divalidasi di controller).
  Resolusi: **aturan kategori** → **aturan bawaan peran** (category_id null) → fallback kode
  (`LoanRule::FALLBACKS`). Aturan dipakai untuk kuota per kategori, lama pinjam, perpanjangan,
  dan tarif/batas denda.

### 4.2 Anggota
- **`users`** — satu tabel untuk akun & data anggota (skala ±1.500 baris, tidak perlu dipisah):
  `name`, `username` (unik, untuk login), `email` (nullable, unik), `password`,
  `role` (`admin|pustakawan|guru|siswa`), `nis_nip` (nullable, unik), `class_id` (nullable),
  `major_id` (nullable, untuk guru), `phone`, `photo_path`, `can_borrow` (bool), `is_active`,
  `last_login_at`.
  Login memakai `username` (NIS/NIP lebih mudah diingat siswa daripada email).
- **`alumni`** — arsip identitas anggota yang sudah lulus/berhenti: `slims_member_id`, `name`,
  `username`, `nis_nip`, `class_id`, `major_id`, `classroom_name` (untuk data lama), `graduation_year`,
  `transferred_at`, `notes`. Pinjaman & denda memakai relasi **polimorfik `borrower`**
  (`User` atau `Alumnus`), sehingga saat anggota dipindahkan ke alumni: identitas disalin,
  seluruh riwayat dialihkan, lalu baris user **dihapus permanen** tanpa kehilangan riwayat.
  Transfer tersedia per anggota dan per kelas (massal). Alumni tidak bisa login/meminjam.
  **Sinkronisasi SLiMS:** user berlabel `(ALUMNI …)` dipindahkan ke alumni lewat
  `php artisan sip:sync-alumni` (dry-run default, `--write` untuk menerapkan) — pinjaman aktif
  dan denda ikut dialihkan, lalu user dihapus permanen. Importer juga mengenali label ini dan
  mengarahkan pinjaman ke `Alumnus` alih-alih membuat user.
- **Rombel dari akhiran nama:** `php artisan sip:sync-rombel` memisahkan akhiran `1`–`3`
  (mis. `XI TKJ 2`) menjadi kelas `XI TKJ 2`, membersihkan nama, dan memperbarui siswa + alumni.
  Kelas lama yang sudah tidak ada di master dibuat sebagai arsip nonaktif. Importer juga
  menerapkan aturan yang sama saat mengimpor anggota baru.
  **Tidak ada registrasi publik.** Password awal = tanggal lahir / NIS, wajib ganti saat login pertama
  (`must_change_password`).

### 4.3 Katalog
- **`books`** (bibliografi/judul) — `title`, `publisher_id`, **`publish_place`** (tempat terbit),
  `published_year`, `isbn` (nullable; boleh memakai strip, pencarian & deteksi duplikat menormalkan strip/spasi/titik), `category_id`, **`gmd`** (bentuk/media, default `teks`), `ddc_code` (nullable),
  **`call_number`** (no. panggil, otomatis), `language`, `pages`,
  **kolasi terstruktur**: `preliminary_pages` (mis. `xii`), `illustration` (`ilus.`, `peta`, `foto`, …),
  `collation_note` (`bibl.`, `ind.`, `glos.`, `lamp.`), `size_cm`, `accompanying` (materi pendamping) —
  kolasi (`xii, 320 hlm. : ilus., bibl. ; 24 cm + 1 CD-ROM`) dirangkai otomatis oleh accessor
  `collation`, sehingga jumlah halaman tidak diduplikasi,
  `synopsis`, `cover_path`, `edition`, `series`, `created_by`.
- **`publishers`** — master penerbit, relasi **one-to-many** ke buku (`books.publisher_id`).
  Form memakai input dengan datalist: pilih penerbit yang ada atau ketik nama baru (dibuat otomatis).
- **`authors`** + pivot **`book_author`** — **pengarang many-to-many** (satu buku boleh lebih dari
  satu pengarang). Form buku memakai input chip dengan datalist: pilih pengarang yang ada atau
  ketik nama baru. Nomor panggil memakai pengarang pertama. Importer SLiMS mengambil seluruh
  baris `biblio_author`, jadi multi-pengarang ikut terbawa.
  **No. panggil** dibuat otomatis saat simpan: `{DDC atau kode kategori} {3 huruf pengarang} {huruf awal judul}`
  → contoh `005.133 BUD p`. Dihitung ulang setiap kali judul/pengarang/DDC/kategori berubah; perintah
  `php artisan sip:call-numbers` untuk menghitung ulang seluruh koleksi (atau setelah impor data).
  Form buku menampilkan **pratinjau realtime di klien** (`resources/js/lib/callNumber.js`, aturan identik
  dengan server) dan menandai "akan diperbarui saat disimpan" bila nilainya berbeda.
- **`book_copies`** (eksemplar fisik) — `book_id`, `inventory_code` (unik, kode yang ditempel/di-scan),
  `source` (`pembelian|bosp|hibah|droping`), `acquired_at`, `price`, `shelf_location`,
  `status` (`tersedia|dipinjam|rusak|hilang|dihapus`), `condition_note`.
  Format kode usulan: `{kode_kategori}-{tahun}-{urut}` → `600-2024-0001`.
  **Satu baris = satu buku fisik.** Ini kunci akurasi inventaris.

### 4.4 Sirkulasi
- **`loans`** — `code` (no. transaksi, mis. `PJM-20250101-0001`), `book_copy_id`,
  `borrower_type`/`borrower_id` (polimorfik: `User` atau `Alumnus`),
  `borrowed_at`, `due_at`, `returned_at` (nullable), `extensions_count`,
  `status` (`dipinjam|dikembalikan|hilang`), `borrowed_by` (petugas), `returned_to` (petugas), `notes`.
  Status `terlambat` **tidak disimpan** — dihitung dari `due_at < now()` (accessor + query scope)
  agar tidak perlu cron untuk mengubah status.
- **`loan_extensions`** — `loan_id`, `previous_due_at`, `new_due_at`, `approved_by`, `created_at`
  (jejak audit perpanjangan).
- **`fines`** — `loan_id`, `borrower_type`/`borrower_id`, `type` (`terlambat|rusak|hilang`), `amount`, `paid_amount`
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

## 5. Aturan Bisnis (diatur per peran × kategori)

Aturan **tidak lagi hardcode per peran**. Setiap kombinasi **peran × kategori** punya satu baris
`loan_rules`; baris `category_id = null` adalah bawaan peran dan dipakai bila kategori tidak punya
aturan khusus. Semua dapat diubah di menu **Aturan pinjam** (`/aturan-pinjam`, admin).

| Parameter | Arti |
|---|---|
| `max_books` | Batas jumlah pinjaman **aktif pada kategori tersebut** (bukan total semua kategori) |
| `loan_days` | Lama pinjam (jatuh tempo = tanggal pinjam + `loan_days`) |
| `max_extensions` | Batas perpanjangan; `0` = tidak boleh diperpanjang |
| `fine_per_day` | Tarif denda keterlambatan per hari |
| `fine_max_percent` | Batas maksimal denda terhadap harga eksemplar |

Nilai bawaan hasil seeder (bisa diubah kapan saja):

| Aturan | Siswa | Guru/Karyawan |
|---|---|---|
| Maks. buku per kategori | 3 eksemplar | 6 eksemplar |
| Lama pinjam | 7 hari | 14 hari |
| Perpanjangan | 1× | 2× |
| Denda keterlambatan | Rp500 / hari | Rp1.000 / hari |
| Batas maksimal denda | 100% harga buku | 100% harga buku |

Aturan tambahan:
1. Tidak boleh meminjam bila masih ada pinjaman **terlambat** atau **denda belum lunas**
   (berlaku lintas kategori).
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
  GET  /laporan             → laporan per jenis + rentang tanggal
  GET  /laporan/csv          → unduh CSV sesuai filter
  GET  /laporan/pdf          → unduh PDF berkop (staf)
  GET  /denda                → daftar denda, aksi bayar/bebaskan
  GET  /laporan              → pilih periode + jenis laporan, preview
  GET  /laporan/{jenis}/pdf|excel
  GET  /aturan-pinjam        (role: admin) → daftar aturan peran × kategori
  GET  /pengaturan           (role: admin)
  POST /pengaturan/backup     → jalankan backup manual
  GET  /log-aktivitas         (role: admin)
  GET  /log-aktivitas        (role: admin)

/publik
  GET  /                         → tamu: /katalog; staf: /dashboard; anggota: /riwayat
  GET  /katalog                  → pencarian judul, filter kategori, status ketersediaan
  GET  /katalog/{book}           → detail + status tiap eksemplar
  GET  /riwayat                  → pinjaman aktif, perpanjangan mandiri, denda, riwayat
  POST /riwayat/{loan}/perpanjang
  GET  /cetak/kartu              → cetak kartu anggota (staf)
  GET  /cetak/label/{book}       → cetak label barcode eksemplar (staf)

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
                    LoanRule, Fine, Setting, ActivityLog
  Policies/         BookPolicy, BookCopyPolicy, MemberPolicy, LoanPolicy, FinePolicy
  Services/         CirculationService.php (aturan per kategori), FineCalculator.php,
                    InventoryCodeGenerator.php, ReportService.php, ReportPdf.php,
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
    Rules/{Index,Form}, Logs/Index, Print/{Cards,Labels}, Catalog/{Index,Show}, My/History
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
- [x] **SweetAlert2** untuk seluruh konfirmasi, modal transfer alumni, dan pratinjau impor
      (dialog bertema, tombol bahaya, loading) — menggantikan `window.confirm` dan modal kustom.
- [x] **Naik Kelas otomatis**: tiap kelas dipetakan ke kelas tujuan atau "Lulus ke alumni";
      sekali klik memindahkan seluruh siswa (`POST /kelas/{id}/naik-kelas`), termasuk pemetaan inline
      di daftar kelas dan validasi tujuan. Kelulusan mempertahankan pinjaman/denda sebagai alumni.
      **Naik Kelas Massal** memproses semua kelas yang sudah dipetakan sekaligus dengan snapshot siswa
      (siswa yang baru naik tidak ikut diproses dua kali).
- [x] CRUD buku + upload sampul + CRUD eksemplar (auto-generate `inventory_code`)
- [x] **Buat eksemplar massal** 1–500 sekaligus (`POST /buku/{book}/eksemplar/massal`): kode inventaris
      berurutan dibuat sekali pindai database (`InventoryCodeGenerator::many`), sumber/rak/harga seragam,
      lalu diarahkan ke halaman terakhir daftar eksemplar
- [x] Kode eksemplar `{tahun2}-{urut}` → `26-0001`; nomor urut **reset setiap tahun** (format bisa
      diubah di Pengaturan, placeholder `{kategori}`, `{tahun}`, `{tahun2}`, `{urut}`)
- [x] Daftar eksemplar berpaginasi (25/halaman) + filter kode/rak/status; halaman detail buku
      hanya memuat 10 eksemplar teratas dengan tautan “kelola eksemplar” (buku dengan >1.000 eksemplar tetap ringan)
- [x] Bibliografi tambahan: **tempat terbit**, **kolasi**, dan **no. panggil otomatis**
      (`CallNumberGenerator`, tampil di daftar/detail/katalog/label, perintah `sip:call-numbers`)
- [x] **Kategori dan GMD dipisahkan**: field `gmd` (default `teks`) dengan pilihan bentuk media,
      tampil di form/daftar/detail/katalog/label; label "Kategori" kembali berdiri sendiri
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

> **Migrasi frontend: Blade + Alpine → Inertia + Vue 3 (setelah M2)**
> - Dependensi: `inertiajs/inertia-laravel` (v3.7), `@inertiajs/vue3` (v3.11), `tightenco/ziggy`,
>   `@vitejs/plugin-vue`. `alpinejs` dilepas.
> - Semua controller mengembalikan `Inertia::render('Folder/Halaman', [...])`; tidak ada `view()` lagi.
> - `HandleInertiaRequests` membagikan `app`, `auth.user`, `nav` (menu tersaring peran), dan `flash`.
> - `resources/views/` tinggal `app.blade.php` (root template wajib Inertia). Seluruh UI lain adalah
>   komponen Vue di `resources/js/Pages`.
> - `bootstrap/app.php` merender `Error.vue` untuk 403/404/419/429/500/503.
> - Endpoint `GET /sirkulasi/cari` mengembalikan JSON; meja sirkulasi memakai fetch + debounce.
> - Verifikasi Chromium headless: 22/22 skenario halaman/form, 16/16 konteks tunggal & URL rapi,
>   17/17 audit URL, tanpa error konsol.

### M3 — Dashboard & Laporan (2 hari) — ✅ SELESAI
- [x] Dashboard: statistik nyata + grafik Chart.js (peminjaman 30 hari, buku terpopuler, koleksi per kategori)
      lewat komponen `Components/ChartPanel.vue` (line/bar/doughnut, reaktif, destroy saat unmount)
- [x] Halaman `/laporan` dengan 6 jenis laporan: sirkulasi, keterlambatan, buku terpopuler,
      inventaris per kategori, rekap denda, eksemplar rusak & hilang
- [x] Rentang tanggal bebas (`dari`–`sampai`), default bulan berjalan; validasi rentang terbalik
- [x] Ringkasan angka per jenis laporan + tabel dinamis (kolom mengikuti jenis)
- [x] Export **CSV** (`/laporan/csv`): pemisah `;`, BOM UTF-8 (aman dibuka di Excel), nama berkas
      `laporan-{jenis}-{dari}-{sampai}.csv`
- [x] URL rapi: parameter default tidak ditulis (`/laporan`), hanya jenis/rentang non-default yang muncul
- **Verifikasi Chromium:** 3 canvas grafik tergambar; 16/16 skenario laporan; 13/13 skenario CSV
  (status 200, `text/csv`, header `;`, BOM, isi sesuai rentang, rentang terbalik ditolak 422);
  tanpa error konsol.
- **Catatan:** PDF berkop sekolah ditunda ke M5 sesuai keputusan (CSV dulu).
- **Selesai bila:** laporan bulan berjalan cocok dengan data uji manual. ✔

### M4 — Cetak & Katalog Publik (1–2 hari) — ✅ SELESAI
- [x] Kartu anggota siap cetak: `/cetak/kartu` (filter peran & kelas, maks 240 per cetak),
      ukuran 85×54 mm, 2 kolom A4, barcode **Code128** dari NIS/NIP
- [x] Label barcode eksemplar: `/cetak/label/{book}` (3 kolom A4) berisi judul, kode inventaris, rak
- [x] Cetak lewat browser (`window.print()`) + CSS `@media print`: sidebar/topbar/filter disembunyikan,
      ukuran A4, `break-inside: avoid`, `print-color-adjust: exact`
- [x] Barcode dibuat server-side dengan `picqer/php-barcode-generator` (SVG, tanpa dependensi JS)
- [x] Katalog publik `/katalog` + `/katalog/{book}`: pencarian, filter kategori, hanya-tersedia,
      badge ketersediaan, detail buku + status tiap eksemplar
- [x] Area siswa/guru `/riwayat`: pinjaman aktif, perpanjangan mandiri, denda, riwayat (+ pagination)
- [x] Navigasi berbasis peran: siswa/guru hanya melihat **Katalog** & **Riwayat saya**;
      login diarahkan ke `/dashboard` (staf) atau `/riwayat` (anggota); tamu diarahkan ke katalog
- **Verifikasi Chromium:** 18/18 skenario lolos — katalog publik untuk tamu, detail buku,
  kartu 2 buah dengan 47 bar barcode, label 1 buah dengan 34 bar, mode cetak menyembunyikan
  sidebar/header/filter, login siswa → `/riwayat`, perpanjangan mandiri berhasil, siswa ditolak (403)
  saat membuka `/dashboard`, tanpa error konsol.
- **Catatan:** PDF (dompdf) belum dipakai — keputusan: cetak via browser dulu (bisa "Save as PDF").
  Logo sekolah belum tersedia, kartu memakai monogram **SIP**.
- **Selesai bila:** barcode hasil cetak terbaca scanner dan cocok dengan data di sistem. ✔ (SVG Code128
  diuji terbentuk benar; pembacaan fisik perlu dicek dengan scanner/printer nyata)

### M5 — Penyempurnaan (2 hari) — ✅ SELESAI
- [x] Pengaturan sistem — **dikerjakan lebih awal (sebelum M2)**: `/pengaturan`, khusus `admin`,
      16 kunci dalam 4 kelompok, pratinjau kode inventaris & perhitungan denda
- [x] Log aktivitas `/log-aktivitas` (admin): filter deskripsi, pengguna, aksi, dan rentang tanggal
- [x] **PDF laporan** (`/laporan/pdf`): dompdf A4 landscape, kop sekolah, ringkasan, tabel,
      kolom tanda tangan kepala sekolah & petugas; dibuat dari HTML builder (tanpa file Blade baru)
- [x] Backup database: `php artisan sip:backup` — **SQLite** (copy berkas), **MySQL/MariaDB** (`mysqldump`),
      **PostgreSQL** (`pg_dump`, plain SQL, `--no-owner --no-privileges`, `PGPASSWORD`/`PGSSLMODE` dari config);
      simpan 14 berkas terakhir, dijadwalkan tiap hari 23.00, plus tombol **Backup sekarang** +
      daftar berkas di Pengaturan
- [x] Peringatan pinjaman terlambat di dashboard (jumlah + 5 contoh + tautan ke daftar terlambat)
- [x] Aksesibilitas: skip-link "Lewati ke konten", `aria-current` pada menu aktif, `main#main`,
      ring fokus `:focus-visible` global, semua input berlabel, pesan validasi Bahasa Indonesia
- [ ] Dark mode — **dilewati (opsional)**: tidak termasuk kebutuhan sekolah saat ini
- **Verifikasi Chromium:** 16/16 skenario (peringatan terlambat, skip-link/aria-current, log + filter,
  backup manual + daftar berkas, PDF `%PDF-` 863 KB, tanpa error konsol).
- **Catatan:** backup berisi salinan database apa adanya — simpan di luar folder publik dan
  jangan commit (`/storage/app/backups` sudah di-`.gitignore`).
- **Restore:** PostgreSQL `psql -U user -d db < file.sql` · MySQL `mysql -u user -p db < file.sql` ·
  SQLite: hentikan aplikasi lalu salin berkas `.sqlite` kembali ke `database/`.
- **Verifikasi PostgreSQL:** dibuat DB uji, `migrate --seed`, `sip:backup` menghasilkan dump 39 KB
  (20 tabel termasuk `loan_rules`), lalu di-restore ke DB baru → 20 tabel, 2 aturan, user `admin` utuh.

### Impor Excel/CSV buku & anggota — ✅ SELESAI
- `maatwebsite/excel` 4.x membaca `.xlsx`, `.xls`, dan `.csv` (sheet pertama, maksimal 2.000 baris).
- **Buku** (`POST /buku/impor`): judul, pengarang (`;`), penerbit, tempat/tahun terbit, ISBN, kategori
  (kode/nama), GMD, DDC, bahasa, halaman, kolasi, edisi, seri, sinopsis, dan `jumlah_eksemplar`
  (membuat eksemplar otomatis dengan kode inventaris). Duplikat ISBN/judul+tahun dilewati.
- **Anggota** (`POST /anggota/impor`): nama, username, NIS/NIP, role, kelas, jurusan, telepon, email.
- **Pratinjau wajib sebelum impor** (`POST /buku/impor/preview`, `/anggota/impor/preview`): tombol
  Impor selalu membuka **modal pratinjau** (ringkasan total/siap/dilewati/gagal + status per baris);
  impor baru berjalan setelah menekan “Impor sekarang”. Bisa dibatalkan/Escape tanpa menulis apa pun.
- Baris gagal dilaporkan lewat `import_errors` (maksimal 5 ditampilkan).
- **Template siap pakai** (`/buku/impor/template`, `/anggota/impor/template`): file `.xlsx` ringan
  (±14 KB) dengan **hanya header yang dihias** (isi tidak diwarnai agar berkas tidak membengkak),
  komentar per kolom, dropdown validasi (kategori/GMD/kelas/jurusan/role), sheet **Referensi**,
  sheet **Petunjuk**, serta **contoh pada baris data pertama** yang otomatis diabaikan saat impor
  (nama berawalan “Contoh:”). Kolasi buku diisi **satu kolom** (`kolasi`) dan dipecah otomatis oleh
  `CollationParser` menjadi halaman/ilustrasi/catatan/ukuran/materi pendamping.

### Impor data dari SLiMS 9 (dilakukan sebelum M6) — ✅ SELESAI
- Command `php artisan sip:import-alumni` — merekonstruksi alumni yang sudah dihapus dari `member`
  SLiMS: nama & ID diambil dari `system_log` (`DELETE member data (Nama) with ID (…)`), kelas dari
  `loan_history`, riwayat pinjaman dari `loan` yang eksemplarnya masih ada
  (`--with-loans`, idempotent lewat `slims_loan_id`). Hasil: 7.983 alumni, 289.162 riwayat pinjaman.
- Command `php artisan sip:import-slims` (koneksi `slims` via `SLIMS_DB_*`, idempotent lewat kolom
  `slims_biblio_id` / `slims_item_id` / `slims_member_id` / `slims_loan_id`, mendukung `--dry-run`,
  `--only=`, `--loans=active|history|all`, `--limit=`, `--fast-hash`)
- Pemetaan: `biblio` → `books` (judul, pengarang, penerbit, kota terbit, tahun, ISBN, DDC,
  no. panggil dari `classification`), kolasi teks dipecah otomatis, GMD dari `mst_gmd`
  (DVD/CD → sumber elektronik, lainnya teks), kategori dari `mst_coll_type` dominan per judul
- `item` → `book_copies` (kode inventaris = `item_code`, rak = `mst_location`, status
  R → rusak, MIS → hilang), `member` → `users` (kelas & jurusan dibentuk dari `mst_member_type`,
  kata sandi direset ke NIS + wajib ganti), `loan` → `loans` (kode `SLIMS-{loan_id}`)
- Hasil impor (diselaraskan dengan statistik SLiMS): **4.868 judul · 107.702 eksemplar ·
  1.562 anggota · 25.937 pinjaman (3.132 aktif)** · 16 kategori · 17 jurusan · 19 kelas
- Penyesuaian setelah audit angka SLiMS:
  - 15 judul `opac_hide=1` di-soft-delete agar jumlah judul = 4.867 (sisa 1 = buku uji manual
    "Kahanan Desa Peniti" milik pemilik proyek)
  - 5 eksemplar dengan `biblio_id` 0/NULL ditempatkan pada buku penampung tersembunyi
    "Tanpa Judul (migrasi SLiMS)" → total eksemplar 107.702
  - `item_code` dengan spasi di belakang diperbaiki (1 pinjaman aktif sebelumnya terlewat)
  - Tanggal MySQL `0000-00-00` dinormalisasi menjadi `null`
- **Rekonsiliasi angka:** SLiMS menghitung tersedia = 107.702 − 3.132 = 104.570. Di aplikasi,
  104.515 `tersedia` + 56 `rusak` + 3.131 copy `dipinjam` = 107.702. Selisih karena (a) 56 eksemplar
  berstatus Repair/Rusak, (b) 1 eksemplar (copy 67842) tercatat dipinjam oleh 2 pinjaman aktif
  di data SLiMS.
- **Catatan penting:** 297.109 pinjaman lama tidak dapat diimpor karena `member_id`-nya sudah
  dihapus dari SLiMS (alumni) — relasi ke anggota wajib ada. `loan_history` (141.985 baris)
  seluruhnya sudah ada di `loan`. Denda historis tidak diimpor.
- Backup database aplikasi dibuat sebelum impor (`storage/app/backups`).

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
  `nis_nip`, `loans(status, due_at)`, `loans(borrower_type, borrower_id)`, `book_copies(book_id, status)`.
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
- [ ] Pinjam melebihi batas **kategori** → ditolak, kategori lain tetap boleh
- [ ] Aturan kategori menimpa aturan bawaan (lama pinjam & tarif denda ikut berubah)
- [ ] Kombinasi peran+kategori ganda ditolak di halaman Aturan pinjam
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
