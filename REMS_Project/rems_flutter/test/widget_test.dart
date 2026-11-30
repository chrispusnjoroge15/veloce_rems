import 'package:flutter_test/flutter_test.dart';
import 'package:rems_flutter/main.dart';

void main() {
  testWidgets('RemsFlutterApp builds cleanly', (WidgetTester tester) async {
    await tester.pumpWidget(const RemsFlutterApp());
    await tester.pump();
    expect(find.byType(RemsFlutterApp), findsOneWidget);
  });
}