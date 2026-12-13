import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'package:wagir_digital/widgets/common.dart';

void main() {
  testWidgets('StatusBadge menampilkan label status', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: StatusBadge(status: 'selesai', label: 'Selesai'),
        ),
      ),
    );

    expect(find.text('Selesai'), findsOneWidget);
  });

  testWidgets('EmptyView menampilkan judul dan keterangan', (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: EmptyView(
            title: 'Belum ada surat',
            description: 'Surat baru akan tampil di sini.',
          ),
        ),
      ),
    );

    expect(find.text('Belum ada surat'), findsOneWidget);
    expect(find.text('Surat baru akan tampil di sini.'), findsOneWidget);
    expect(find.byIcon(Icons.inbox_outlined), findsOneWidget);
  });
}
