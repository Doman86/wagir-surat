import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../state/auth_store.dart';
import '../utils/format.dart';
import '../widgets/common.dart';
import 'scan_screen.dart';

class DashboardTab extends StatefulWidget {
  const DashboardTab({super.key, required this.onOpenTab});

  final void Function(int index) onOpenTab;

  @override
  State<DashboardTab> createState() => _DashboardTabState();
}

class _DashboardTabState extends State<DashboardTab> {
  Map<String, dynamic>? _data;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await context.read<AuthStore>().api.get('/dashboard');
      if (!mounted) return;
      setState(() => _data = data);
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView();
    if (_error != null) {
      return EmptyView(title: 'Gagal memuat beranda', description: _error, action: FilledButton(onPressed: _load, child: const Text('Coba lagi')));
    }

    final user = context.watch<AuthStore>().user!;
    final stats = _data!['statistik'] as Map<String, dynamic>? ?? {};
    final suratTerbaru = _data!['surat_terbaru'] as List? ?? [];
    final aktivitas = _data!['aktivitas'] as List? ?? [];

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [Color(0xFF1D4ED8), Color(0xFF3B82F6)]),
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('${_data!['sapaan'] ?? 'Selamat datang'},', style: const TextStyle(color: Colors.white70, fontSize: 13)),
                const SizedBox(height: 2),
                Text(user.name, style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.bold)),
                const SizedBox(height: 4),
                Text(
                  '${user.roleLabel ?? ''}${user.jabatan == null ? '' : ' · ${user.jabatan}'}',
                  style: const TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.7,
            children: [
              _StatCard(label: 'Surat masuk', value: stats['surat_masuk_total'], color: const Color(0xFF1D4ED8)),
              _StatCard(label: 'Surat berjalan', value: stats['surat_masuk_aktif'], color: const Color(0xFFB45309)),
              _StatCard(label: 'Surat selesai', value: stats['surat_masuk_selesai'], color: const Color(0xFF059669)),
              _StatCard(label: 'Tugas saya', value: stats['tugas_saya'], color: const Color(0xFF0284C7)),
              _StatCard(label: 'Surat keluar bulan ini', value: stats['surat_keluar_bulan_ini'], color: const Color(0xFF475569)),
              _StatCard(label: 'Notifikasi baru', value: stats['notifikasi_belum_dibaca'], color: const Color(0xFFE11D48)),
            ],
          ),
          const SizedBox(height: 16),
          const Text('Menu Utama', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          const SizedBox(height: 10),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.35,
            children: [
              _MenuCard(icon: Icons.mail_outline, label: 'Surat Masuk', onTap: () => widget.onOpenTab(1)),
              _MenuCard(icon: Icons.task_outlined, label: 'Tugas Saya', onTap: () => widget.onOpenTab(2)),
              _MenuCard(icon: Icons.notifications_outlined, label: 'Notifikasi', onTap: () => widget.onOpenTab(3)),
              _MenuCard(
                icon: Icons.document_scanner_outlined,
                label: 'Scan Dokumen',
                onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const ScanScreen())),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SectionCard(
            title: 'Surat Terbaru',
            child: suratTerbaru.isEmpty
                ? const Text('Belum ada surat masuk.', style: TextStyle(color: Color(0xFF64748B)))
                : Column(
                    children: suratTerbaru.map<Widget>((item) {
                      final surat = item as Map<String, dynamic>;
                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(surat['perihal']?.toString() ?? '-', maxLines: 1, overflow: TextOverflow.ellipsis),
                        subtitle: Text(
                          '${surat['nomor_agenda']} · ${formatDate(surat['tanggal_diterima']?.toString())}',
                          style: const TextStyle(fontSize: 12),
                        ),
                        trailing: StatusBadge(
                          status: surat['status']?.toString() ?? '',
                          label: surat['status_label']?.toString() ?? '-',
                        ),
                        onTap: () => widget.onOpenTab(1),
                      );
                    }).toList(),
                  ),
          ),
          SectionCard(
            title: 'Aktivitas Terbaru',
            child: aktivitas.isEmpty
                ? const Text('Belum ada aktivitas.', style: TextStyle(color: Color(0xFF64748B)))
                : Column(
                    children: aktivitas.map<Widget>((item) {
                      final aktivitasItem = item as Map<String, dynamic>;
                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: const Icon(Icons.history, color: Color(0xFF94A3B8)),
                        title: Text(aktivitasItem['keterangan']?.toString() ?? aktivitasItem['aksi']?.toString() ?? '-', style: const TextStyle(fontSize: 13)),
                        subtitle: Text(
                          '${aktivitasItem['nama_pengguna'] ?? '-'} · ${formatDateTime(aktivitasItem['created_at']?.toString())}',
                          style: const TextStyle(fontSize: 11),
                        ),
                      );
                    }).toList(),
                  ),
          ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  const _StatCard({required this.label, required this.value, required this.color});

  final String label;
  final dynamic value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
          const SizedBox(height: 4),
          Text('${value ?? 0}', style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: color)),
        ],
      ),
    );
  }
}

class _MenuCard extends StatelessWidget {
  const _MenuCard({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(12)),
              child: Icon(icon, color: const Color(0xFF1D4ED8)),
            ),
            const SizedBox(height: 8),
            Text(label, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
          ],
        ),
      ),
    );
  }
}
