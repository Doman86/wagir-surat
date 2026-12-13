import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../state/auth_store.dart';
import '../utils/format.dart';
import '../widgets/common.dart';
import 'surat_detail_screen.dart';

class SuratListScreen extends StatefulWidget {
  const SuratListScreen({super.key});

  @override
  State<SuratListScreen> createState() => _SuratListScreenState();
}

class _SuratListScreenState extends State<SuratListScreen> {
  final _search = TextEditingController();
  List<dynamic> _items = [];
  String? _status;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await context.read<AuthStore>().api.get('/surat-masuk', query: {
        'q': _search.text.trim(),
        'status': _status,
        'per_page': 50,
      });
      if (!mounted) return;
      setState(() => _items = data['data'] as List? ?? []);
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _search,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _load(),
                  decoration: InputDecoration(
                    hintText: 'Cari nomor, asal surat, perihal...',
                    prefixIcon: const Icon(Icons.search),
                    isDense: true,
                    suffixIcon: _search.text.isEmpty
                        ? null
                        : IconButton(
                            icon: const Icon(Icons.clear),
                            onPressed: () {
                              _search.clear();
                              _load();
                            },
                          ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              IconButton.filledTonal(
                onPressed: _showFilter,
                icon: Badge(isLabelVisible: _status != null, child: const Icon(Icons.filter_list)),
                tooltip: 'Filter status',
              ),
            ],
          ),
        ),
        if (_loading) const LinearProgressIndicator(minHeight: 2),
        Expanded(
          child: _error != null
              ? EmptyView(title: 'Gagal memuat surat', description: _error, action: FilledButton(onPressed: _load, child: const Text('Coba lagi')))
              : _items.isEmpty
                  ? const EmptyView(title: 'Belum ada surat', description: 'Surat yang menjadi wewenang Anda akan tampil di sini.')
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: ListView.separated(
                        padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                        itemCount: _items.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (context, index) {
                          final item = _items[index] as Map<String, dynamic>;
                          return InkWell(
                            borderRadius: BorderRadius.circular(16),
                            onTap: () async {
                              await Navigator.of(context).push(
                                MaterialPageRoute(builder: (_) => SuratDetailScreen(id: item['id'] as int)),
                              );
                              _load();
                            },
                            child: Container(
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
                                        child: Text(
                                          item['nomor_agenda']?.toString() ?? '-',
                                          style: const TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF1D4ED8), fontSize: 13),
                                        ),
                                      ),
                                      StatusBadge(
                                        status: item['status']?.toString() ?? '',
                                        label: item['status_label']?.toString() ?? '-',
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    item['perihal']?.toString() ?? '-',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 14),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    '${item['asal_surat']} · ${formatDate(item['tanggal_diterima']?.toString())}',
                                    style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                  ),
                                  if ((item['jumlah_tugas'] as int? ?? 0) > 0) ...[
                                    const SizedBox(height: 6),
                                    Text(
                                      'Tugas selesai ${item['jumlah_tugas_selesai']}/${item['jumlah_tugas']}',
                                      style: const TextStyle(fontSize: 11, color: Color(0xFF059669)),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
        ),
      ],
    );
  }

  Future<void> _showFilter() async {
    final selected = await showModalBottomSheet<String?>(
      context: context,
      builder: (context) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Padding(
              padding: EdgeInsets.all(16),
              child: Text('Filter Status Surat', style: TextStyle(fontWeight: FontWeight.bold)),
            ),
            for (final entry in const [
              [null, 'Semua status'],
              ['diterima_pelayanan', 'Diterima Pelayanan'],
              ['menunggu_camat', 'Menunggu Camat'],
              ['menunggu_sekcam', 'Menunggu Sekcam'],
              ['menunggu_konfirmasi_kasi', 'Menunggu Konfirmasi Kasi'],
              ['diproses', 'Sedang Diproses'],
              ['selesai', 'Selesai'],
              ['dikembalikan', 'Dikembalikan'],
            ])
              ListTile(
                title: Text(entry[1]!),
                trailing: _status == entry[0] ? const Icon(Icons.check, color: Color(0xFF1D4ED8)) : null,
                onTap: () => Navigator.of(context).pop(entry[0]),
              ),
          ],
        ),
      ),
    );

    if (selected != _status) {
      setState(() => _status = selected);
      _load();
    }
  }
}
