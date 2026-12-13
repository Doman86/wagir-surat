# Panduan Instalasi — Wagir Digital

Panduan ini memakai Windows + Laragon. Perintah dijalankan di terminal dari folder
proyek `wagir-surat`.

## 1. Kebutuhan

| Perangkat | Versi minimal | Catatan |
| --- | --- | --- |
| PHP | 8.3 | Ekstensi wajib: `pdo_mysql`, `openssl`, `mbstring`, `fileinfo`, `gd`, `curl` |
| Composer | 2.x | Untuk dependency backend |
| MySQL | 8.0 | Laragon sudah menyediakan |
| Node.js | 20 | Untuk website (Vite) |
| Flutter | 3.50 | Untuk aplikasi Android |
| Tesseract | opsional | Hanya untuk OCR gambar di server |
| Firebase | opsional | Hanya untuk push notification |

Catatan: tes backend memakai MySQL, bukan SQLite. Pastikan ekstensi `pdo_mysql`
aktif. Jalankan `php -m` untuk memeriksa.

## 2. Backend Laravel

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat dua database di MySQL:

```sql
CREATE DATABASE wagir_surat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE wagir_surat_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `.env`:

```env
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wagir_surat
DB_USERNAME=root
DB_PASSWORD=
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
```

Lalu jalankan:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API berjalan di `http://localhost:8000/api`.

### Akun awal

Semua akun contoh memakai kata sandi `password`. Ganti sebelum dipakai.

| Email | Role |
| --- | --- |
| admin@wagir.test | Admin |
| pelayanan@wagir.test | Pelayanan |
| camat@wagir.test | Camat |
| sekcam@wagir.test | Sekcam |
| kasi.pemerintahan@wagir.test | Kasi |
| kasi.pembangunan@wagir.test | Kasi |

### Menjalankan tes

Tes memakai database `wagir_surat_test` yang diatur di `phpunit.xml`. Database
tersebut akan dimigrasi ulang setiap kali tes berjalan. Jangan arahkan ke
database produksi.

```bash
cd backend
php artisan test
```

Saat dokumen ini dibuat: 14 tes, 122 assertion, semua lolos.

### Penjadwalan pengingat otomatis

Pengingat tenggat berjalan lewat scheduler Laravel. Di Windows, tambahkan satu
tugas ke Task Scheduler yang dijalankan setiap menit:

```
D:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe D:\laragon\www\wagir-surat\backend\artisan schedule:run
```

Di Linux, tambahkan cron:

```
* * * * * cd /path/wagir-surat/backend && php artisan schedule:run >> /dev/null 2>&1
```

Uji manual:

```bash
php artisan wagir:reminder-tenggat
```

Jumlah hari pengingat diatur pada menu Pengaturan, kunci
`reminder_deadline_days` (bawaan 1 hari).

## 3. Website React

```bash
cd web
npm install
npm run dev
```

Buka `http://localhost:5173`. Vite meneruskan `/api` dan `/storage` ke
`http://127.0.0.1:8000`, jadi backend harus berjalan.

Untuk build produksi:

```bash
npm run build
```

Hasil build ada di `web/dist`. Arahkan web server ke folder tersebut dan teruskan
`/api` ke backend Laravel. Variabel `VITE_API_URL` dapat dipakai bila API berada
di alamat lain:

```env
VITE_API_URL=https://api.example.go.id/api
```

## 4. Aplikasi Flutter

```bash
cd mobile
flutter pub get
flutter run
```

Alamat API bawaan adalah `http://10.0.2.2:8000/api` untuk emulator Android.
Untuk HP fisik, pakai alamat IP komputer server:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

Build APK:

```bash
flutter build apk --release
```

Pemindaian dokumen memakai kamera/galeri, mengubah halaman menjadi PDF, lalu
mengunggahnya ke API. Izin kamera dan penyimpanan mengikuti konfigurasi plugin
`image_picker` pada Android.

## 5. Push notification (Firebase Cloud Messaging)

Push bersifat opsional. Tanpa konfigurasi ini, notifikasi tetap tersimpan dan
tampil di dalam aplikasi.

Langkah di server:

1. Buat proyek Firebase dan aplikasi Android dengan package
   `id.go.malang.wagir_digital`.
2. Unduh service account JSON dari Firebase Console.
3. Simpan file di luar folder publik, misalnya
   `backend/storage/app/firebase-service-account.json`.
4. Buka menu Pengaturan sebagai admin, isi `fcm_service_account_path` dengan
   path absolut file tersebut.
5. Periksa bahwa `GET /api/settings` menampilkan `fcm_configured: true`.

Langkah di aplikasi Android:

Aplikasi sudah memuat `firebase_core` dan `firebase_messaging`, serta
mendaftarkan token setelah login dan menghapusnya saat logout. Nilai Firebase
diberikan saat build, sehingga tidak wajib memakai `google-services.json`:

```bash
flutter run \
  --dart-define=FIREBASE_PROJECT_ID=wagir-digital \
  --dart-define=FIREBASE_API_KEY=... \
  --dart-define=FIREBASE_APP_ID=... \
  --dart-define=FIREBASE_MESSAGING_SENDER_ID=...
```

Bila keempat nilai kosong, aplikasi berjalan normal tanpa push notification.
Nilai diambil dari pengaturan aplikasi Android di Firebase Console. Izin
`POST_NOTIFICATIONS` sudah ditambahkan pada AndroidManifest.

## 6. OCR (Tesseract)

OCR server bersifat opsional dan hanya memproses berkas gambar.

1. Pasang Tesseract dan bahasa Indonesia (`ind`).
2. Buka menu Pengaturan sebagai admin.
3. Isi `ocr_tesseract_path` dengan path absolut `tesseract.exe`.
4. Isi `ocr_language` dengan `ind`.
5. Uji dari detail dokumen atau endpoint `POST /api/dokumen/{id}/ocr`.

Untuk PDF, kirim teks OCR dari perangkat pada body `{ "text": "...", "engine": "mobile" }`.
Kualitas OCR bergantung pada kualitas foto dan hasil OCR perangkat.

## 7. Backup

Backup manual database:

```bash
mysqldump -uroot wagir_surat > backup/wagir_surat-$(date +%F).sql
```

Backup dokumen:

```
backend/storage/app/public/dokumen
```

Jadwalkan keduanya setiap hari, simpan di mesin terpisah, dan uji proses
restore secara berkala. Jangan simpan backup hanya di komputer yang sama.

## 8. Catatan produksi

- Set `APP_ENV=production` dan `APP_DEBUG=false`.
- Ganti semua akun dan kata sandi contoh.
- Jalankan `php artisan config:cache`, `route:cache`, dan `view:cache`.
- Gunakan HTTPS dan batasi akses ke backend.
- Atur `QUEUE_CONNECTION` dan jalankan `php artisan queue:work` bila antrean
  notifikasi dipakai.
- Periksa izin folder `storage` dan `bootstrap/cache`.
- Simpan service account Firebase dan file `.env` di luar repositori.
