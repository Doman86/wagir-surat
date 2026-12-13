# WAGIR DIGITAL

Sistem informasi administrasi surat untuk Kantor Kecamatan Wagir, Kabupaten
Malang. Terdiri dari backend Laravel REST API, website React, aplikasi Android
Flutter, dan database MySQL yang sama.

## Struktur

```
wagir-surat/
├── backend/   Laravel 13 REST API, MySQL, Sanctum
├── web/       React 19 + Vite + TypeScript + Tailwind CSS
├── mobile/    Flutter 3.50 (Android)
└── docs/      Master plan, database, alur sistem, API, instalasi
```

## Fitur

- Surat masuk: nomor agenda otomatis, scan dokumen, pencarian, filter.
- Disposisi digital Camat dan Sekcam dengan riwayat revisi dan cetak PDF.
- Pembagian tugas Kasi secara paralel atau berurutan.
- Monitoring status dan timeline perjalanan surat.
- Surat keluar: nomor otomatis, rekap, ekspor PDF/Excel.
- Arsip terpusat: pencarian isi dokumen, unduh ZIP, OCR opsional.
- Notifikasi dalam aplikasi, push FCM opsional, pengingat manual dan otomatis.
- Scanner dokumen di Android: multi-halaman, hitam-putih/warna, gabung PDF.
- Laporan PDF dan Excel dari data database.
- Manajemen pengguna, jabatan, bagian, dan pengaturan sistem.

## Mulai cepat

```bash
# 1. Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Buat database wagir_surat dan wagir_surat_test di MySQL, lalu:
php artisan migrate --seed
php artisan storage:link
php artisan serve

# 2. Website
cd ../web
npm install
npm run dev

# 3. Mobile
cd ../mobile
flutter pub get
flutter run
```

Akun contoh: `admin@wagir.test`, `pelayanan@wagir.test`, `camat@wagir.test`,
`sekcam@wagir.test`, `kasi.pemerintahan@wagir.test`,
`kasi.pembangunan@wagir.test`. Kata sandi semua akun: `password`.

## Pengujian

```bash
cd backend && php artisan test    # 14 tes, 122 assertion, memakai database MySQL uji
cd web && npm run build           # typecheck + build produksi
cd mobile && flutter analyze && flutter test
```

## Dokumentasi

- [Rencana induk](docs/master-plan.md)
- [Desain database dan ERD](docs/database-design.md)
- [Alur sistem](docs/system-flow.md)
- [Dokumentasi API](docs/api-documentation.md)
- [Panduan instalasi](docs/installation-guide.md)

## Konfigurasi yang perlu diisi kantor

Format nomor surat dan agenda, kop instansi, akun pegawai, kredensial Firebase,
dan path Tesseract. Semua dijelaskan pada panduan instalasi dan menu Pengaturan.
# wagir-surat
