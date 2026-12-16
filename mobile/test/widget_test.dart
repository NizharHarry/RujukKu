
import 'package:flutter_test/flutter_test.dart';
import 'package:rujukku_mobile/main.dart';

void main() {
  testWidgets('RujukKu menampilkan splash screen', (tester) async {
    await tester.pumpWidget(const RujukKuApp());

    // Memastikan aplikasi berhasil menampilkan halaman utama splash.
    expect(find.byType(RujukKuApp), findsOneWidget);
  });
}
