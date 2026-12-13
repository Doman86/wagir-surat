/// Alamat API Laravel.
///
/// Android emulator memakai 10.0.2.2 untuk mengakses komputer host.
/// Untuk HP fisik, jalankan aplikasi dengan alamat server kantor:
/// flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
const String apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'http://10.0.2.2:8000/api',
);

const String appName = 'Wagir Digital';
const String instansi = 'Kecamatan Wagir, Kabupaten Malang';

/// Nilai Firebase untuk push notification (opsional).
/// Isi saat build, contoh:
/// flutter run --dart-define=FIREBASE_PROJECT_ID=wagir-digital \
///   --dart-define=FIREBASE_API_KEY=... --dart-define=FIREBASE_APP_ID=... \
///   --dart-define=FIREBASE_MESSAGING_SENDER_ID=...
const String firebaseProjectId = String.fromEnvironment('FIREBASE_PROJECT_ID');
const String firebaseApiKey = String.fromEnvironment('FIREBASE_API_KEY');
const String firebaseAppId = String.fromEnvironment('FIREBASE_APP_ID');
const String firebaseMessagingSenderId = String.fromEnvironment('FIREBASE_MESSAGING_SENDER_ID');
