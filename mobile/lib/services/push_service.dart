import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../api/api_client.dart';
import '../config.dart';

/// Pendaftaran perangkat untuk push notification Firebase Cloud Messaging.
///
/// Fitur ini hanya aktif bila empat nilai Firebase diberikan saat build:
/// FIREBASE_PROJECT_ID, FIREBASE_API_KEY, FIREBASE_APP_ID, dan
/// FIREBASE_MESSAGING_SENDER_ID. Tanpa nilai tersebut, aplikasi tetap berjalan
/// normal dan notifikasi dalam aplikasi tetap tersedia.
class PushService {
  PushService._();

  static final PushService instance = PushService._();

  String? _token;
  bool _initialized = false;

  bool get _configured =>
      firebaseProjectId.isNotEmpty &&
      firebaseApiKey.isNotEmpty &&
      firebaseAppId.isNotEmpty &&
      firebaseMessagingSenderId.isNotEmpty;

  Future<void> initialize(ApiClient api) async {
    if (_initialized || !_configured) return;
    _initialized = true;

    try {
      await Firebase.initializeApp(
        options: const FirebaseOptions(
          projectId: firebaseProjectId,
          apiKey: firebaseApiKey,
          appId: firebaseAppId,
          messagingSenderId: firebaseMessagingSenderId,
        ),
      );

      final settings = await FirebaseMessaging.instance.requestPermission();
      if (settings.authorizationStatus == AuthorizationStatus.denied) return;

      final token = await FirebaseMessaging.instance.getToken();
      if (token != null) {
        _token = token;
        await _register(api, token);
      }

      FirebaseMessaging.instance.onTokenRefresh.listen((newToken) {
        _token = newToken;
        _register(api, newToken);
      });
    } catch (error) {
      debugPrint('Push notification tidak aktif: $error');
    }
  }

  Future<void> _register(ApiClient api, String token) async {
    if (api.token == null) return;

    try {
      await api.post('/device-tokens', {'token': token, 'platform': 'android'});
    } catch (_) {
      // Pendaftaran gagal tidak boleh mengganggu penggunaan aplikasi.
    }
  }

  Future<void> remove(ApiClient api) async {
    final token = _token;
    if (token == null) return;

    try {
      await api.delete('/device-tokens', {'token': token});
    } catch (_) {
      // Abaikan bila jaringan bermasalah.
    }
  }
}
