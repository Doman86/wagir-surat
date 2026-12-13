# Wagir Digital — Aplikasi Android

Aplikasi Flutter untuk pegawai Kecamatan Wagir. Memakai REST API Laravel yang
sama dengan website.

## Menjalankan

```bash
flutter pub get
flutter run
```

Alamat API bawaan `http://10.0.2.2:8000/api` untuk emulator Android. Untuk HP
fisik, arahkan ke IP komputer server:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

## Fitur

- Login sesuai role dan sesi tersimpan di perangkat.
- Beranda sesuai role: statistik, surat terbaru, aktivitas.
- Daftar surat, detail surat, lembar disposisi, timeline.
- Disposisi Camat dan Sekcam, pemilihan Kasi, metode paralel/berurutan.
- Tugas Kasi: konfirmasi, hasil pekerjaan, status.
- Notifikasi dalam aplikasi.
- Scan dokumen: kamera/galeri, hitam-putih atau warna, urutan halaman,
  pratinjau PDF, unggah ke API.
- Pratinjau dan unduh dokumen.

## Pengujian

```bash
flutter analyze
flutter test
```

## Catatan

- Push notification bersifat opsional. Isi `FIREBASE_PROJECT_ID`,
  `FIREBASE_API_KEY`, `FIREBASE_APP_ID`, dan `FIREBASE_MESSAGING_SENDER_ID`
  lewat `--dart-define` saat build. Lihat `docs/installation-guide.md` bagian 5.
- Pemindaian memakai pemrosesan gambar (orientasi, grayscale, kontras). Deteksi
  tepi dan koreksi perspektif penuh belum diterapkan.
