import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/ui/kit/app_text_field.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

import '../support/test_app.dart';

/// AGENTS.md rule 11: one focus indicator (ring); the border colour never changes on focus.
void main() {
  BoxDecoration ringOf(WidgetTester tester) => tester
      .widget<DecoratedBox>(find.byKey(const ValueKey('ring-focus-decoration')))
      .decoration as BoxDecoration;

  testWidgets('focus shows the ring and keeps the border colour', (tester) async {
    await tester.pumpWidget(const TestApp(child: AppTextField(label: 'อีเมล', isRequired: true)));

    final theme = Theme.of(tester.element(find.byType(TextField)));
    final enabled = theme.inputDecorationTheme.enabledBorder! as OutlineInputBorder;
    final focused = theme.inputDecorationTheme.focusedBorder! as OutlineInputBorder;
    expect(focused.borderSide.color, enabled.borderSide.color);

    expect(ringOf(tester).boxShadow, isEmpty);
    await tester.tap(find.byType(TextField));
    await tester.pump();
    expect(ringOf(tester).boxShadow, [const BoxShadow(color: AppRing.color, spreadRadius: AppRing.width)]);
  });

  testWidgets('label is visible above the field and marked required', (tester) async {
    await tester.pumpWidget(const TestApp(child: AppTextField(label: 'อีเมล', isRequired: true)));
    expect(find.text('อีเมล *', findRichText: true), findsOneWidget);
  });

  testWidgets('works at text scale 2.0 without overflow', (tester) async {
    await tester.pumpWidget(
      const TestApp(textScale: 2, child: AppTextField(label: 'อีเมล', hint: 'ใช้อีเมลที่ติดต่อได้', errorText: 'กรุณากรอกอีเมล')),
    );
    expect(tester.takeException(), isNull);
  });
}
