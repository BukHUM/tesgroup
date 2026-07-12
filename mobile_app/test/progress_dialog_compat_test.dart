import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';

void main() {
  testWidgets('ProgressDialog hide after fast response does not leave spinner', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        navigatorKey: appRootNavigatorKey,
        home: const Scaffold(body: Text('home')),
      ),
    );

    final ctx = appRootNavigatorKey.currentContext!;
    final pr = ProgressDialog(ctx, isDismissible: false);

    // Simulate show then immediate hide (fast 405) before dialog fully settles.
    final showFuture = pr.show();
    await tester.pump(); // build dialog route
    await tester.pump(const Duration(milliseconds: 50));
    await pr.hideAsync();
    await showFuture;
    await tester.pump(); // apply pop
    await tester.pump(const Duration(milliseconds: 50));

    expect(find.byType(CircularProgressIndicator), findsNothing);
    expect(find.text('home'), findsOneWidget);
  });

  testWidgets('ProgressDialog dismissAll clears stuck overlay', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        navigatorKey: appRootNavigatorKey,
        home: const Scaffold(body: Text('home')),
      ),
    );

    final ctx = appRootNavigatorKey.currentContext!;
    final pr = ProgressDialog(ctx);
    final showFuture = pr.show();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));
    await showFuture;
    expect(find.byType(CircularProgressIndicator), findsOneWidget);

    await ProgressDialog.dismissAllAsync();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 50));
    expect(find.byType(CircularProgressIndicator), findsNothing);
  });
}
