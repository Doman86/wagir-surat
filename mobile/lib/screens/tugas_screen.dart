import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/models.dart';
import '../state/auth_store.dart';
import '../utils/format.dart';
import '../widgets/common.dart';
import 'surat_detail_screen.dart';

class TugasScreen extends StatefulWidget {
  const TugasScreen({super.key});

  @override
  State<TugasScreen> createState() => _TugasScreenState();
}

class _TugasScreenState extends State<TugasScreen> {
  List<Tugas> _items = [];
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
      final data = await context.read<AuthStore>().api.get('/tugas', query: {'per_page': 100});
      if (!mounted) return;
      setState(() => _items = (data['data'] as List? ?? []).map((e) => Tugas.fromJson(e as Map<String, dynamic>)).toList());
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _confirm(Tugas tugas) async {
    try {
      await context.read<AuthStore>().api.post('/tugas/${tugas.id}/konfirmasi');
      if (!mounted) return;
      showSnack(context, 'Tugas dikonfirmasi.');
      await _load();
    } on ApiException catch (error) {
      if (mounted) showSnack(context, error.message);
    }
  }

  Future<void> _complete(Tugas tugas) async {
    final hasil = TextEditingController();
    final submit = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Selesaikan Tugas'),
        content: TextField(
          controller: hasil,
          minLines: 3,
          maxLines: 6,
          decoration: const InputDecoration(labelText: 'Hasil pekerjaan *'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Simpan')),
        ],
      ),
    );

    if (submit != true) return;
    if (hasil.text.trim().isEmpty) {
      if (mounted) showSnack(context, 'Hasil wajib diisi.');
      return;
    }

    try {
      await context.read<AuthStore>().api.post('/tugas/${tugas.id}/selesai', {'hasil': hasil.text.trim()});
      if (!mounted) return;
      showSnack(context, 'Tugas selesai.');
      await _load();
    } on ApiException catch (error) {
      if (mounted) showSnack(context, error.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView();
    if (_error != null) {
      return EmptyView(title: 'Gagal memuat tugas', description: _error, action: FilledButton(onPressed: _load, child: const Text('Coba lagi')));
    }
    if (_items.isEmpty) {
      return const EmptyView(title: 'Tidak ada tugas', description: 'Tugas dari Sekcam akan muncul di sini.');
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _items.length,
        separatorBuilder: (_, __) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          final tugas = _items[index];
          return Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(tugas.perihal ?? '-', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                    ),
                    StatusBadge(status: tugas.status, label: tugas.statusLabel),
                  ],
                ),
                const SizedBox(height: 4),
                Text('${tugas.nomorAgenda ?? ''} · tenggat ${formatDate(tugas.tenggat)}',
                    style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                if (tugas.instruksiCamat != null) ...[
                  const SizedBox(height: 8),
                  Text('Camat: ${tugas.instruksiCamat}', style: const TextStyle(fontSize: 12)),
                ],
                if (tugas.instruksiSekcam != null) ...[
                  const SizedBox(height: 4),
                  Text('Sekcam: ${tugas.instruksiSekcam}', style: const TextStyle(fontSize: 12)),
                ],
                if (tugas.instruksiKhusus != null) ...[
                  const SizedBox(height: 4),
                  Text('Khusus: ${tugas.instruksiKhusus}', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                ],
                const SizedBox(height: 8),
                Row(
                  children: [
                    if (tugas.canConfirm)
                      FilledButton(onPressed: () => _confirm(tugas), child: const Text('Konfirmasi')),
                    if (tugas.canWork) ...[
                      const SizedBox(width: 8),
                      FilledButton.tonal(onPressed: () => _complete(tugas), child: const Text('Tandai Selesai')),
                    ],
                    const Spacer(),
                    TextButton(
                      onPressed: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => SuratDetailScreen(id: tugas.suratMasukId)),
                      ),
                      child: const Text('Lihat Surat'),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
