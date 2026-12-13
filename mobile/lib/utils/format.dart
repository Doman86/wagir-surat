import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

String formatDate(String? value) {
  if (value == null || value.isEmpty) return '-';
  final date = DateTime.tryParse(value);
  if (date == null) return value;
  return DateFormat('dd MMM yyyy', 'id_ID').format(date);
}

String formatDateTime(String? value) {
  if (value == null || value.isEmpty) return '-';
  final date = DateTime.tryParse(value);
  if (date == null) return value;
  return DateFormat('dd MMM yyyy HH:mm', 'id_ID').format(date.toLocal());
}

Color statusColor(String status) {
  switch (status) {
    case 'selesai':
      return const Color(0xFF059669);
    case 'dikembalikan':
      return const Color(0xFFE11D48);
    case 'diproses':
    case 'dikonfirmasi':
      return const Color(0xFF0284C7);
    case 'menunggu':
    case 'menunggu_camat':
    case 'menunggu_sekcam':
    case 'menunggu_konfirmasi_kasi':
    case 'menunggu_antrian':
      return const Color(0xFFB45309);
    default:
      return const Color(0xFF1D4ED8);
  }
}
