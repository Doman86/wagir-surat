import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../api/api_client.dart';
import '../models/models.dart';
import '../services/push_service.dart';

class AuthStore extends ChangeNotifier {
  AuthStore() : api = ApiClient();

  final ApiClient api;
  User? user;
  bool loading = true;

  Future<void> restore() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('token');
    final cached = prefs.getString('user');

    if (token == null || token.isEmpty) {
      loading = false;
      notifyListeners();
      return;
    }

    api.token = token;
    if (cached != null) {
      try {
        user = User.fromJson(jsonDecode(cached) as Map<String, dynamic>);
      } catch (_) {
        user = null;
      }
    }

    try {
      final data = await api.get('/me');
      user = User.fromJson(data['user'] as Map<String, dynamic>);
      await prefs.setString('user', jsonEncode(user!.toJson()));
      await PushService.instance.initialize(api);
    } catch (_) {
      // Token tidak berlaku lagi.
      await prefs.remove('token');
      await prefs.remove('user');
      api.token = null;
      user = null;
    }

    loading = false;
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    final data = await api.post('/login', {
      'email': email,
      'password': password,
      'device_name': 'mobile',
    });

    api.token = data['token'] as String;
    user = User.fromJson(data['user'] as Map<String, dynamic>);

    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('token', api.token!);
    await prefs.setString('user', jsonEncode(user!.toJson()));
    await PushService.instance.initialize(api);
    notifyListeners();
  }

  Future<void> logout() async {
    await PushService.instance.remove(api);
    try {
      await api.post('/logout');
    } catch (_) {
      // Abaikan bila jaringan bermasalah.
    }
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('token');
    await prefs.remove('user');
    api.token = null;
    user = null;
    notifyListeners();
  }

  bool hasPermission(String permission) => user?.hasPermission(permission) ?? false;
}
