import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';

/// Device flows (`.ai/rules/80-testing.md` → Integration tests). Fill in once login exists:
/// login → list → detail → back; settings tab switch; logout clears data; one performance trace.
void main() {
  final binding = IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  testWidgets('main list scrolls without jank', (tester) async {
    // await bootstrapForTest(tester);  // pump the app with test overrides
    await binding.watchPerformance(() async {
      // await tester.fling(find.byType(Scrollable).first, const Offset(0, -2000), 3000);
      await tester.pumpAndSettle();
    }, reportKey: 'main_list_scroll');
  }, skip: true); // enable when the first list screen exists
}
