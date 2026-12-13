import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../config.dart';
import '../state/auth_store.dart';
import '../widgets/common.dart';

class ProfilScreen extends StatelessWidget {
  const ProfilScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthStore>();
    final user = auth.user!;

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            children: [
              CircleAvatar(
                radius: 34,
                backgroundColor: const Color(0xFFEFF6FF),
                child: Text(
                  user.name.isEmpty ? '?' : user.name.substring(0, 1).toUpperCase(),
                  style: const TextStyle(fontSize: 26, fontWeight: FontWeight.bold, color: Color(0xFF1D4ED8)),
                ),
              ),
              const SizedBox(height: 12),
              Text(user.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
              Text(user.email, style: const TextStyle(fontSize: 13, color: Color(0xFF64748B))),
              const SizedBox(height: 8),
              Wrap(
                spacing: 6,
                children: [
                  Chip(label: Text(user.roleLabel ?? '-', style: const TextStyle(fontSize: 11))),
                  if (user.jabatan != null) Chip(label: Text(user.jabatan!, style: const TextStyle(fontSize: 11))),
                  if (user.bagian != null) Chip(label: Text(user.bagian!, style: const TextStyle(fontSize: 11))),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        SectionCard(
          title: 'Tentang Aplikasi',
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('$appName — Sistem Informasi Administrasi Surat', style: TextStyle(fontSize: 13)),
              const SizedBox(height: 4),
              const Text(instansi, style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              const SizedBox(height: 8),
              const Text(
                'Notifikasi dalam aplikasi tersimpan di server. Push notification memerlukan konfigurasi Firebase pada server dan aplikasi.',
                style: TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: () async {
              final confirm = await showDialog<bool>(
                context: context,
                builder: (context) => AlertDialog(
                  title: const Text('Keluar dari aplikasi?'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
                    FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Keluar')),
                  ],
                ),
              );
              if (confirm == true && context.mounted) {
                await context.read<AuthStore>().logout();
              }
            },
            icon: const Icon(Icons.logout, color: Color(0xFFE11D48)),
            label: const Text('Keluar', style: TextStyle(color: Color(0xFFE11D48))),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(vertical: 14),
              side: const BorderSide(color: Color(0xFFFECDD3)),
            ),
          ),
        ),
      ],
    );
  }
}
