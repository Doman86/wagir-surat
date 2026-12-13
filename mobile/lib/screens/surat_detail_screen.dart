import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:printing/printing.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../models/models.dart';
import '../state/auth_store.dart';
import '../utils/format.dart';
import '../widgets/common.dart';
import 'scan_screen.dart';

class SuratDetailScreen extends StatefulWidget {
  const SuratDetailScreen({super.key, required this.id});

  final int id;

  @override
  State<SuratDetailScreen> createState() => _SuratDetailScreenState();
}

class _SuratDetailScreenState extends State<SuratDetailScreen> {
  SuratMasukDetail? _detail;
  List<KasiOption> _kasi = [];
  String? _error;
  bool _loading = true;
  bool _busy = false;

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
      final auth = context.read<AuthStore>();
      final data = await auth.api.get('/surat-masuk/${widget.id}');
      if (_kasi.isEmpty) {
        try {
          final master = await auth.api.get('/master/data');
          final list = master['kasi'] as List? ?? [];
          _kasi = list.map((e) => KasiOption.fromJson(e as Map<String, dynamic>)).toList();
        } catch (_) {
          _kasi = [];
        }
      }
      if (!mounted) return;
      setState(() => _detail = SuratMasukDetail.fromJson(data['data'] as Map<String, dynamic>));
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = error.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _run(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
    } on ApiException catch (error) {
      if (mounted) showSnack(context, error.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _forward() async {
    final auth = context.read<AuthStore>();
    await _run(() async {
      await auth.api.post('/surat-masuk/${widget.id}/teruskan-camat');
      if (!mounted) return;
      showSnack(context, 'Surat diteruskan kepada Camat.');
      await _load();
    });
  }

  Future<void> _markRead() async {
    final auth = context.read<AuthStore>();
    await _run(() async {
      await auth.api.post('/surat-masuk/${widget.id}/baca');
      await _load();
    });
  }

  Future<void> _showCamatDialog() async {
    final auth = context.read<AuthStore>();
    final instruksi = TextEditingController();
    final tenggat = ValueNotifier<DateTime?>(null);
    final teruskan = ValueNotifier<bool>(true);

    final submit = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Disposisi Camat'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: instruksi,
                minLines: 3,
                maxLines: 5,
                decoration: const InputDecoration(labelText: 'Instruksi / informasi *'),
              ),
              const SizedBox(height: 12),
              ValueListenableBuilder<DateTime?>(
                valueListenable: tenggat,
                builder: (context, value, _) => ListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Tenggat'),
                  subtitle: Text(value == null ? 'Belum dipilih' : formatDate(value.toIso8601String())),
                  trailing: const Icon(Icons.calendar_today, size: 18),
                  onTap: () async {
                    final picked = await showDatePicker(
                      context: context,
                      initialDate: value ?? DateTime.now(),
                      firstDate: DateTime.now().subtract(const Duration(days: 1)),
                      lastDate: DateTime.now().add(const Duration(days: 365)),
                    );
                    if (picked != null) tenggat.value = picked;
                  },
                ),
              ),
              ValueListenableBuilder<bool>(
                valueListenable: teruskan,
                builder: (context, value, _) => CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: value,
                  onChanged: (checked) => teruskan.value = checked ?? true,
                  title: const Text('Teruskan kepada Sekcam', style: TextStyle(fontSize: 13)),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Simpan')),
        ],
      ),
    );

    if (submit != true) return;

    if (instruksi.text.trim().isEmpty) {
      if (mounted) showSnack(context, 'Instruksi Camat wajib diisi.');
      return;
    }

    await _run(() async {
      await auth.api.post('/surat-masuk/${widget.id}/disposisi-camat', {
        'instruksi': instruksi.text.trim(),
        if (tenggat.value != null) 'tenggat': tenggat.value!.toIso8601String().substring(0, 10),
        'teruskan': teruskan.value,
      });
      if (!mounted) return;
      showSnack(context, 'Disposisi Camat disimpan.');
      await _load();
    });
  }

  Future<void> _showSekcamDialog() async {
    final auth = context.read<AuthStore>();
    final instruksi = TextEditingController();
    final khusus = <int, TextEditingController>{};
    final selected = <int>{};
    final tenggat = ValueNotifier<DateTime?>(null);
    String metode = 'paralel';

    final submit = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Disposisi Sekcam'),
          content: SizedBox(
            width: 520,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  TextField(
                    controller: instruksi,
                    minLines: 2,
                    maxLines: 4,
                    decoration: const InputDecoration(labelText: 'Instruksi umum *'),
                  ),
                  const SizedBox(height: 12),
                  const Text('Pilih Kasi penerima tugas *', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                  if (_kasi.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 8),
                      child: Text('Belum ada akun Kasi aktif.', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                    ),
                  for (final kasi in _kasi)
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        CheckboxListTile(
                          contentPadding: EdgeInsets.zero,
                          value: selected.contains(kasi.id),
                          onChanged: (checked) => setDialogState(() {
                            if (checked == true) {
                              selected.add(kasi.id);
                            } else {
                              selected.remove(kasi.id);
                            }
                          }),
                          title: Text(kasi.name, style: const TextStyle(fontSize: 13)),
                          subtitle: kasi.jabatan == null ? null : Text(kasi.jabatan!, style: const TextStyle(fontSize: 11)),
                          dense: true,
                        ),
                        if (selected.contains(kasi.id))
                          Padding(
                            padding: const EdgeInsets.only(left: 12, bottom: 8),
                            child: TextField(
                              controller: khusus.putIfAbsent(kasi.id, TextEditingController.new),
                              decoration: const InputDecoration(labelText: 'Instruksi khusus (opsional)', isDense: true),
                            ),
                          ),
                      ],
                    ),
                  const SizedBox(height: 8),
                  DropdownButtonFormField<String>(
                    initialValue: metode,
                    decoration: const InputDecoration(labelText: 'Metode pembagian tugas'),
                    items: const [
                      DropdownMenuItem(value: 'paralel', child: Text('Paralel (bersamaan)')),
                      DropdownMenuItem(value: 'berurutan', child: Text('Berurutan')),
                    ],
                    onChanged: (value) => metode = value ?? 'paralel',
                  ),
                  const SizedBox(height: 8),
                  ValueListenableBuilder<DateTime?>(
                    valueListenable: tenggat,
                    builder: (context, value, _) => ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: const Text('Tenggat'),
                      subtitle: Text(value == null ? 'Belum dipilih' : formatDate(value.toIso8601String())),
                      trailing: const Icon(Icons.calendar_today, size: 18),
                      onTap: () async {
                        final picked = await showDatePicker(
                          context: context,
                          initialDate: value ?? DateTime.now(),
                          firstDate: DateTime.now().subtract(const Duration(days: 1)),
                          lastDate: DateTime.now().add(const Duration(days: 365)),
                        );
                        if (picked != null) tenggat.value = picked;
                      },
                    ),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
            FilledButton(
              onPressed: () {
                if (instruksi.text.trim().isEmpty || selected.isEmpty) {
                  showSnack(context, 'Instruksi dan minimal satu Kasi wajib diisi.');
                  return;
                }
                Navigator.pop(context, true);
              },
              child: const Text('Simpan & Teruskan'),
            ),
          ],
        ),
      ),
    );

    if (submit != true) return;

    await _run(() async {
      await auth.api.post('/surat-masuk/${widget.id}/disposisi-sekcam', {
        'instruksi': instruksi.text.trim(),
        'kasi_ids': selected.toList(),
        'instruksi_khusus': {
          for (final id in selected)
            if ((khusus[id]?.text ?? '').trim().isNotEmpty) '$id': khusus[id]!.text.trim(),
        },
        'metode': metode,
        if (tenggat.value != null) 'tenggat': tenggat.value!.toIso8601String().substring(0, 10),
      });
      if (!mounted) return;
      showSnack(context, 'Tugas diteruskan kepada Kasi.');
      await _load();
    });
  }

  Future<void> _scanUpload() async {
    final result = await Navigator.of(context).push<String>(MaterialPageRoute(builder: (_) => const ScanScreen()));
    if (result == null || !mounted) return;

    final auth = context.read<AuthStore>();
    await _run(() async {
      await auth.api.upload(
        '/surat-masuk/${widget.id}/dokumen',
        fileField: 'dokumen',
        filePath: result,
        fileName: 'scan-${DateTime.now().millisecondsSinceEpoch}.pdf',
      );
      if (!mounted) return;
      showSnack(context, 'Hasil scan diunggah.');
      await _load();
    });
  }

  Future<void> _confirmTugas(Tugas tugas, String action) async {
    final auth = context.read<AuthStore>();
    await _run(() async {
      await auth.api.post('/tugas/${tugas.id}/$action');
      await _load();
    });
  }

  Future<void> _completeTugas(Tugas tugas) async {
    final auth = context.read<AuthStore>();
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
      if (mounted) showSnack(context, 'Hasil pekerjaan wajib diisi.');
      return;
    }

    await _run(() async {
      await auth.api.post('/tugas/${tugas.id}/selesai', {'hasil': hasil.text.trim()});
      if (!mounted) return;
      showSnack(context, 'Tugas ditandai selesai.');
      await _load();
    });
  }

  Future<void> _openDokumen(Dokumen dokumen) async {
    final auth = context.read<AuthStore>();
    try {
      final url = dokumen.downloadUrl.startsWith('http') ? dokumen.downloadUrl : '$apiBaseUrl${dokumen.downloadUrl.replaceFirst('/api', '')}';
      final response = await http.get(Uri.parse(url), headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer ${auth.api.token}',
      });

      if (response.statusCode != 200) {
        throw ApiException('Dokumen tidak dapat diunduh.');
      }

      final bytes = Uint8List.fromList(response.bodyBytes);
      if (dokumen.mime?.contains('pdf') == true) {
        await Printing.sharePdf(bytes: bytes, filename: dokumen.namaAsli);
      } else if (mounted) {
        await showDialog(
          context: context,
          builder: (context) => Dialog(
            child: InteractiveViewer(child: Image.memory(bytes)),
          ),
        );
      }
    } catch (error) {
      if (mounted) showSnack(context, error.toString());
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _detail == null) return const Scaffold(body: LoadingView());
    if (_error != null && _detail == null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Surat Masuk')),
        body: EmptyView(title: 'Gagal memuat surat', description: _error, action: FilledButton(onPressed: _load, child: const Text('Coba lagi'))),
      );
    }

    final detail = _detail!;
    final surat = detail.surat;
    final auth = context.watch<AuthStore>();
    final camatTahap = detail.tahapan.where((item) => item.tahap == 'camat').toList();
    final sekcamTahap = detail.tahapan.where((item) => item.tahap == 'sekcam').toList();
    final canMarkRead = (auth.user?.roleName == 'camat' && surat.status == 'menunggu_camat') ||
        (auth.user?.roleName == 'sekcam' && surat.status == 'menunggu_sekcam');

    return Scaffold(
      appBar: AppBar(title: Text(surat.nomorAgenda)),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Container(
              padding: const EdgeInsets.all(16),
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
                      StatusBadge(status: surat.status, label: surat.statusLabel),
                      const Spacer(),
                      Text('Sifat: ${surat.sifat}', style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(surat.perihal, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 6),
                  Text('${surat.asalSurat} · ${formatDate(surat.tanggalDiterima)}', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                ],
              ),
            ),
            const SizedBox(height: 12),
            SectionCard(
              title: 'Identitas Surat',
              child: Column(
                children: [
                  InfoRow(label: 'Nomor agenda', value: surat.nomorAgenda),
                  InfoRow(label: 'Nomor surat', value: surat.nomorSurat ?? '-'),
                  InfoRow(label: 'Pengirim', value: surat.pengirim ?? '-'),
                  InfoRow(label: 'Tanggal surat', value: formatDate(surat.tanggalSurat)),
                  InfoRow(label: 'Tanggal diterima', value: formatDate(surat.tanggalDiterima)),
                  InfoRow(label: 'Isi ringkas', value: detail.isiRingkas ?? surat.isiRingkas ?? '-'),
                  if (detail.catatan != null && detail.catatan!.isNotEmpty) InfoRow(label: 'Catatan', value: detail.catatan!),
                ],
              ),
            ),
            if (detail.tugasSaya != null) ...[
              SectionCard(
                title: 'Tugas Saya',
                trailing: StatusBadge(status: detail.tugasSaya!.status, label: detail.tugasSaya!.statusLabel),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (detail.tugasSaya!.instruksiKhusus != null)
                      Text(detail.tugasSaya!.instruksiKhusus!, style: const TextStyle(fontSize: 13)),
                    if (detail.tugasSaya!.hasil != null) ...[
                      const SizedBox(height: 6),
                      Text('Hasil: ${detail.tugasSaya!.hasil}', style: const TextStyle(fontSize: 13)),
                    ],
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        if (detail.tugasSaya!.canConfirm)
                          FilledButton.icon(
                            onPressed: _busy ? null : () => _confirmTugas(detail.tugasSaya!, 'konfirmasi'),
                            icon: const Icon(Icons.check_circle_outline, size: 18),
                            label: const Text('Konfirmasi'),
                          ),
                        if (detail.tugasSaya!.canWork)
                          FilledButton.icon(
                            onPressed: _busy ? null : () => _completeTugas(detail.tugasSaya!),
                            icon: const Icon(Icons.send_outlined, size: 18),
                            label: const Text('Tandai Selesai'),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
            SectionCard(
              title: 'Lembar Disposisi',
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Disposisi Camat', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                  const SizedBox(height: 4),
                  if (camatTahap.isEmpty)
                    const Text('Belum diisi.', style: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)))
                  else
                    for (final tahap in camatTahap)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 4),
                        child: Text('${tahap.instruksi}\n${tahap.namaPengguna} · ${formatDateTime(tahap.tanggal)}',
                            style: const TextStyle(fontSize: 13)),
                      ),
                  const Divider(height: 20),
                  const Text('Disposisi Sekcam', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                  const SizedBox(height: 4),
                  if (sekcamTahap.isEmpty)
                    const Text('Belum diisi.', style: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)))
                  else
                    for (final tahap in sekcamTahap)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 4),
                        child: Text(
                          '${tahap.instruksi}\nMetode: ${tahap.metode ?? '-'} · ${tahap.namaPengguna}',
                          style: const TextStyle(fontSize: 13),
                        ),
                      ),
                ],
              ),
            ),
            if (detail.penerima.isNotEmpty)
              SectionCard(
                title: 'Penerima Tugas (Kasi)',
                child: Column(
                  children: detail.penerima
                      .map(
                        (tugas) => Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(tugas.kasiName ?? '-', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                                    if (tugas.instruksiKhusus != null)
                                      Text(tugas.instruksiKhusus!, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                  ],
                                ),
                              ),
                              StatusBadge(status: tugas.status, label: tugas.statusLabel),
                            ],
                          ),
                        ),
                      )
                      .toList(),
                ),
              ),
            SectionCard(
              title: 'Dokumen (${detail.dokumen.length})',
              child: detail.dokumen.isEmpty
                  ? const Text('Belum ada dokumen.', style: TextStyle(color: Color(0xFF64748B)))
                  : Column(
                      children: detail.dokumen
                          .map(
                            (dokumen) => ListTile(
                              contentPadding: EdgeInsets.zero,
                              leading: const Icon(Icons.description_outlined),
                              title: Text(dokumen.namaAsli, style: const TextStyle(fontSize: 13)),
                              trailing: const Icon(Icons.download, size: 18),
                              onTap: () => _openDokumen(dokumen),
                            ),
                          )
                          .toList(),
                    ),
            ),
            SectionCard(
              title: 'Riwayat Perjalanan Surat',
              child: detail.riwayat.isEmpty
                  ? const Text('Belum ada riwayat.', style: TextStyle(color: Color(0xFF64748B)))
                  : Column(
                      children: detail.riwayat
                          .map(
                            (item) => ListTile(
                              contentPadding: EdgeInsets.zero,
                              leading: const Icon(Icons.circle, size: 10, color: Color(0xFF1D4ED8)),
                              title: Text(item['aksi']?.toString() ?? '-', style: const TextStyle(fontSize: 13)),
                              subtitle: Text(
                                '${item['nama_pengguna'] ?? '-'} · ${formatDateTime(item['created_at']?.toString())}\n${item['keterangan'] ?? ''}',
                                style: const TextStyle(fontSize: 11),
                              ),
                              isThreeLine: true,
                            ),
                          )
                          .toList(),
                    ),
            ),
            const SizedBox(height: 4),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                if (canMarkRead)
                  OutlinedButton.icon(onPressed: _busy ? null : _markRead, icon: const Icon(Icons.done_all, size: 18), label: const Text('Tandai Dibaca')),
                if (detail.canForward)
                  FilledButton.icon(onPressed: _busy ? null : _forward, icon: const Icon(Icons.send), label: const Text('Teruskan ke Camat')),
                if (detail.canDisposisiCamat)
                  FilledButton.icon(onPressed: _busy ? null : _showCamatDialog, icon: const Icon(Icons.edit), label: const Text('Disposisi Camat')),
                if (detail.canDisposisiSekcam)
                  FilledButton.icon(onPressed: _busy ? null : _showSekcamDialog, icon: const Icon(Icons.edit), label: const Text('Disposisi Sekcam')),
                if (detail.canUpdate)
                  OutlinedButton.icon(onPressed: _scanUpload, icon: const Icon(Icons.document_scanner_outlined), label: const Text('Scan & Unggah')),
              ],
            ),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }
}
