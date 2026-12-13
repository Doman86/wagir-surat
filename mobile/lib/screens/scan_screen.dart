import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:image/image.dart' as img;
import 'package:image_picker/image_picker.dart';
import 'package:path_provider/path_provider.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';

import '../widgets/common.dart';

class _ScanPage {
  _ScanPage({required this.bytes, this.grayscale = true});

  final Uint8List bytes;
  final bool grayscale;
}

class ScanScreen extends StatefulWidget {
  const ScanScreen({super.key});

  @override
  State<ScanScreen> createState() => _ScanScreenState();
}

class _ScanScreenState extends State<ScanScreen> {
  final ImagePicker _picker = ImagePicker();
  final List<_ScanPage> _pages = [];
  bool _busy = false;
  int _quality = 90;

  Future<void> _add(ImageSource source) async {
    try {
      final picked = await _picker.pickImage(source: source, imageQuality: 92, maxWidth: 2400);
      if (picked == null) return;
      final raw = await picked.readAsBytes();
      final processed = _process(raw, grayscale: true);
      setState(() => _pages.add(_ScanPage(bytes: processed)));
    } catch (error) {
      if (mounted) showSnack(context, 'Kamera tidak dapat dibuka: $error');
    }
  }

  Uint8List _process(Uint8List input, {required bool grayscale}) {
    final decoded = img.decodeImage(input);
    if (decoded == null) return input;

    var result = img.bakeOrientation(decoded);
    if (grayscale) {
      result = img.grayscale(result);
    } else {
      result = img.adjustColor(result, contrast: 1.08, saturation: 1.1);
    }
    return Uint8List.fromList(img.encodeJpg(result, quality: _quality));
  }

  void _toggle(int index) {
    final page = _pages[index];
    final toggled = _ScanPage(
      bytes: _process(page.bytes, grayscale: !page.grayscale),
      grayscale: !page.grayscale,
    );
    setState(() => _pages[index] = toggled);
  }

  void _move(int index, int delta) {
    final target = index + delta;
    if (target < 0 || target >= _pages.length) return;
    setState(() {
      final page = _pages.removeAt(index);
      _pages.insert(target, page);
    });
  }

  Future<Uint8List> _buildPdf() async {
    final doc = pw.Document();
    for (final page in _pages) {
      final image = pw.MemoryImage(page.bytes);
      doc.addPage(
        pw.Page(
          pageFormat: PdfPageFormat.a4,
          margin: const pw.EdgeInsets.all(12),
          build: (context) => pw.Center(child: pw.Image(image, fit: pw.BoxFit.contain)),
        ),
      );
    }
    return doc.save();
  }

  Future<void> _previewPdf() async {
    if (_pages.isEmpty) return;
    setState(() => _busy = true);
    try {
      final bytes = await _buildPdf();
      if (!mounted) return;
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (context) => Scaffold(
            appBar: AppBar(title: const Text('Pratinjau PDF')),
            body: PdfPreview(
              build: (format) async => bytes,
              canChangePageFormat: false,
              canChangeOrientation: false,
              canDebug: false,
            ),
          ),
        ),
      );
    } catch (error) {
      if (mounted) showSnack(context, 'Gagal membuat PDF: $error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _finish({required bool share}) async {
    if (_pages.isEmpty) {
      showSnack(context, 'Tambahkan minimal satu halaman.');
      return;
    }

    setState(() => _busy = true);
    try {
      final bytes = await _buildPdf();
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/scan-${DateTime.now().millisecondsSinceEpoch}.pdf');
      await file.writeAsBytes(bytes);

      if (!mounted) return;
      if (share) {
        await Printing.sharePdf(bytes: bytes, filename: 'dokumen-scan.pdf');
      } else {
        Navigator.of(context).pop(file.path);
      }
    } catch (error) {
      if (mounted) showSnack(context, 'Gagal menyimpan PDF: $error');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Scan Dokumen'),
        actions: [
          IconButton(
            tooltip: 'Pratinjau PDF',
            onPressed: _pages.isEmpty || _busy ? null : _previewPdf,
            icon: const Icon(Icons.visibility_outlined),
          ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.all(12),
            child: Column(
              children: [
                Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: _busy ? null : () => _add(ImageSource.camera),
                        icon: const Icon(Icons.photo_camera_outlined),
                        label: const Text('Ambil Foto'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _busy ? null : () => _add(ImageSource.gallery),
                        icon: const Icon(Icons.photo_library_outlined),
                        label: const Text('Galeri'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  '${_pages.length} halaman · atur urutan dengan panah · sentuh halaman untuk hitam-putih / warna',
                  style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                ),
              ],
            ),
          ),
          Expanded(
            child: _pages.isEmpty
                ? const EmptyView(
                    title: 'Belum ada halaman',
                    description: 'Ambil foto dokumen. Semua halaman digabung menjadi satu berkas PDF.',
                  )
                : ReorderableListView.builder(
                    padding: const EdgeInsets.all(12),
                    itemCount: _pages.length,
                    onReorder: (oldIndex, newIndex) {
                      setState(() {
                        if (newIndex > oldIndex) newIndex -= 1;
                        final page = _pages.removeAt(oldIndex);
                        _pages.insert(newIndex, page);
                      });
                    },
                    itemBuilder: (context, index) {
                      final page = _pages[index];
                      return Card(
                        key: ValueKey(page.bytes.hashCode),
                        child: Padding(
                          padding: const EdgeInsets.all(8),
                          child: Row(
                            children: [
                              const Icon(Icons.drag_indicator, color: Color(0xFF94A3B8)),
                              const SizedBox(width: 8),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: Image.memory(page.bytes, width: 64, height: 84, fit: BoxFit.cover),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text('Halaman ${index + 1}', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                                    const SizedBox(height: 4),
                                    Text(
                                      page.grayscale ? 'Hitam putih' : 'Warna',
                                      style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                    ),
                                    const SizedBox(height: 6),
                                    Row(
                                      children: [
                                        IconButton(
                                          visualDensity: VisualDensity.compact,
                                          onPressed: () => _toggle(index),
                                          icon: const Icon(Icons.contrast, size: 18),
                                          tooltip: 'Ubah mode',
                                        ),
                                        IconButton(
                                          visualDensity: VisualDensity.compact,
                                          onPressed: () => _move(index, -1),
                                          icon: const Icon(Icons.arrow_upward, size: 18),
                                        ),
                                        IconButton(
                                          visualDensity: VisualDensity.compact,
                                          onPressed: () => _move(index, 1),
                                          icon: const Icon(Icons.arrow_downward, size: 18),
                                        ),
                                        IconButton(
                                          visualDensity: VisualDensity.compact,
                                          onPressed: () => setState(() => _pages.removeAt(index)),
                                          icon: const Icon(Icons.delete_outline, size: 18, color: Color(0xFFE11D48)),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
          ),
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _busy || _pages.isEmpty ? null : () => _finish(share: true),
                      icon: const Icon(Icons.ios_share),
                      label: const Text('Bagikan PDF'),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: FilledButton.icon(
                      onPressed: _busy || _pages.isEmpty ? null : () => _finish(share: false),
                      icon: _busy
                          ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                          : const Icon(Icons.check),
                      label: const Text('Gunakan PDF'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
