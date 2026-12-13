import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/models.dart';
import '../state/auth_store.dart';
import '../utils/format.dart';
import '../widgets/common.dart';
import 'surat_detail_screen.dart';

class NotifikasiScreen extends StatefulWidget {
  const NotifikasiScreen({super.key});

  @override
  State<NotifikasiScreen> createState() => _NotifikasiScreenState();
}

class _NotifikasiScreenState extends State<NotifikasiScreen> {
  List<Notifikasi> _items = [];
  int _unread = 0;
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
      final data = await context.read<AuthStore>().api.get('/notifikasi', query: {'per_page': 50});
      if (!mounted) return;
      setState(() {
        _items = (data['data'] as List? ?? []).map((e) => Notifikasi.fromJson(e as Map<String, dynamic>)).toList();
        _unread = (data['meta'] as Map<String, dynamic>?)?['unread'] as int? ?? 0;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _read(Notifikasi item) async {
    if (item.isRead) return;
    try {
      await context.read<AuthStore>().api.post('/notifikasi/${item.id}/baca');
      await _load();
    } on ApiException catch (error) {
      if (mounted) showSnack(context, error.message);
    }
  }

  Future<void> _readAll() async {
    try {
      await context.read<AuthStore>().api.post('/notifikasi/baca-semua');
      await _load();
    } on ApiException catch (error) {
      if (mounted) showSnack(context, error.message);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
          child: Row(
            children: [
              Text('$_unread belum dibaca', style: const TextStyle(color: Color(0xFF64748B), fontSize: 13)),
              const Spacer(),
              TextButton.icon(
                onPressed: _unread == 0 ? null : _readAll,
                icon: const Icon(Icons.done_all, size: 18),
                label: const Text('Tandai semua'),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const LoadingView()
              : _error != null
                  ? EmptyView(title: 'Gagal memuat notifikasi', description: _error, action: FilledButton(onPressed: _load, child: const Text('Coba lagi')))
                  : _items.isEmpty
                      ? const EmptyView(title: 'Belum ada notifikasi', description: 'Pemberitahuan disposisi dan tugas akan tampil di sini.')
                      : RefreshIndicator(
                          onRefresh: _load,
                          child: ListView.separated(
                            padding: const EdgeInsets.all(16),
                            itemCount: _items.length,
                            separatorBuilder: (_, __) => const SizedBox(height: 8),
                            itemBuilder: (context, index) {
                              final item = _items[index];
                              return Container(
                                decoration: BoxDecoration(
                                  color: item.isRead ? Colors.white : const Color(0xFFEFF6FF),
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                ),
                                child: ListTile(
                                  leading: Icon(
                                    Icons.notifications_outlined,
                                    color: item.isRead ? const Color(0xFF94A3B8) : const Color(0xFF1D4ED8),
                                  ),
                                  title: Text(
                                    item.title,
                                    style: TextStyle(fontWeight: item.isRead ? FontWeight.w500 : FontWeight.w700, fontSize: 13),
                                  ),
                                  subtitle: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(item.body, style: const TextStyle(fontSize: 12)),
                                      const SizedBox(height: 2),
                                      Text(formatDateTime(item.createdAt), style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
                                    ],
                                  ),
                                  onTap: () async {
                                    await _read(item);
                                    if (!context.mounted) return;
                                    if (item.suratMasukId != null) {
                                      await Navigator.of(context).push(
                                        MaterialPageRoute(builder: (_) => SuratDetailScreen(id: item.suratMasukId!)),
                                      );
                                      _load();
                                    }
                                  },
                                ),
                              );
                            },
                          ),
                        ),
        ),
      ],
    );
  }
}
