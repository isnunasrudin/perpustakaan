# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Pengguna utama adalah **pustakawan dan petugas piket perpustakaan** yang bekerja di meja sirkulasi setiap hari sekolah. Pekerjaan utama mereka: melayani peminjaman dan pengembalian cepat, memastikan setiap eksemplar fisik tercatat, menangani denda, dan menyiapkan laporan.

Pengguna pendamping: **siswa dan guru** yang mencari koleksi di katalog publik serta memeriksa riwayat pinjaman sendiri. **Admin** mengelola akun petugas, aturan pinjam, dan pengaturan aplikasi.

## Product Purpose

SIP-Perpus adalah aplikasi web pengelolaan perpustakaan untuk **satu sekolah** (SMKN 1 Pogalan). Tujuannya membuat operasional perpustakaan harian cepat dan datanya dapat dipercaya: stok eksemplar akurat, tidak ada pinjaman yang hilang jejak, denda terhitung otomatis, dan laporan siap dipakai untuk kebutuhan sekolah.

Keberhasilan berarti transaksi sirkulasi selesai dalam hitungan detik di meja layanan, petugas dapat menemukan siapa meminjam apa tanpa mencocokkan catatan manual, dan kepala sekolah dapat memperoleh rekap koleksi/sirkulasi tanpa menyusun ulang data.

## Positioning

Alur kerja perpustakaan sekolah yang **berpusat pada eksemplar fisik dan kecepatan meja sirkulasi**, bukan pada katalog bibliografi semata: setiap buku fisik punya kode inventaris unik yang dipindai, aturan pinjam ditentukan per peran × kategori, dan riwayat anggota tetap utuh saat siswa menjadi alumni.

Data awal berasal dari SLiMS sekolah, tetapi aplikasi ini menggantikan alur kerja hariannya dengan antarmuka Indonesia yang ringan, bukan menjadi OPAC berbasis MARC.

## Operating Context

- Lingkungan: perpustakaan sekolah menengah kejuruan di Indonesia; satu lokasi, satu tahun ajaran.
- Meja layanan memakai **barcode scanner USB** dan keyboard; petugas bekerja cepat dengan banyak transaksi berurutan.
- Bahasa antarmuka Indonesia, format tanggal Indonesia, timezone `Asia/Jakarta`, nominal rupiah tanpa desimal.
- Data nyata diimpor dari database SLiMS sekolah (buku, eksemplar, anggota, riwayat pinjaman, alumni).
- Pengembangan memakai SQLite; target produksi adalah **MySQL/MariaDB di hosting sekolah biasa (cPanel)** tanpa server tambahan.
- Tidak ada registrasi publik; akun anggota dibuat petugas/admin. Kata sandi awal memakai NIS/NIP dan wajib diganti saat login pertama.
- Empat peran: `admin`, `pustakawan`, `guru`, `siswa`; staf tidak meminjam untuk dirinya sendiri melalui akun staf.

## Capabilities and Constraints

Sudah tersedia: master buku/eksemplar/kategori/pengarang/penerbit, anggota & alumni, aturan pinjam per peran × kategori, sirkulasi (pinjam, kembali, perpanjang, hilang), denda, laporan CSV/PDF, katalog publik, cetak kartu/label barcode, impor SLiMS serta impor Excel/CSV buku & anggota.

Batasan yang disepakati:
- **Tanpa automated test**; verifikasi lewat checklist QA manual dan pengecekan browser. Ini keputusan sadar, bukan kelalaian.
- Non-goal fase ini: e-book reader, OPAC berbasis MARC, RFID, aplikasi mobile native.
- Aplikasi harus ringan dan murah: dapat berjalan di hosting sekolah biasa tanpa layanan tambahan.
- Data anggota/alumni bersifat internal sekolah; tidak ada fitur berbagi data ke pihak ketiga.

Keputusan produk yang belum final: kebijakan peminjaman oleh staf dan kebutuhan rekonsiliasi pinjaman lama dari SLiMS.

## Brand Commitments

- Nama aplikasi: **SIP Perpustakaan**; institusi: **SMKN 1 Pogalan**.
- Antarmuka berbahasa Indonesia dengan nada tenang, tertata, dan mudah dipindai — bukan bahasa pemasaran.
- Kredit pengembang yang ditampilkan: **Isnu Nasrudin**.
- Tidak ada logo, maskot, atau aset merek resmi lain yang ditetapkan.

## Evidence on Hand

- Data perpustakaan nyata hasil impor SLiMS: ribuan judul, puluhan ribu eksemplar, ribuan anggota, dan riwayat pinjaman/alumni.
- Berkas pendukung: `plan.md` (rencana, aktor, model data, keputusan teknis) dan kode aplikasi yang berjalan.
- Tidak ada testimoni pelanggan, studi kasus, benchmark, atau angka pemasaran yang boleh dikarang.

## Product Principles

1. **Meja layanan dulu.** Setiap keputusan desain harus mempercepat transaksi petugas, bukan menambah langkah.
2. **Satu eksemplar, satu kebenaran.** Status fisik dan kode inventaris harus selalu dapat dipertanggungjawabkan.
3. **Jejak tidak boleh hilang.** Pinjaman, denda, dan identitas anggota tetap terbaca setelah anggota lulus atau data berubah.
4. **Ringan di lingkungan sekolah.** Solusi harus muat di hosting sederhana dan tetap nyaman di perangkat layanan sehari-hari.
5. **Tenang dan jelas.** Tampilan membantu petugas fokus pada tugas, bukan bersaing dengan data.

## Accessibility & Inclusion

Kebutuhan yang melekat pada alur kerja: operasi sirkulasi harus dapat diselesaikan dengan **keyboard dan barcode scanner**, fokus berpindah otomatis mengikuti langkah layanan, dan teks tabel/form harus terbaca pada layar desktop sekolah. Standar aksesibilitas formal belum ditetapkan sebagai komitmen produk.
