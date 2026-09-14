import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory_visit/factory_fac_sign_page.dart';
import 'package:signature/signature.dart';

void main() {
  testWidgets('factory fac sign page shows name field and actions', (
    tester,
  ) async {
    await tester.binding.setSurfaceSize(const Size(400, 900));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(
      const MaterialApp(
        home: FactoryFacSignPage(initialSignName: 'สมชาย ทดสอบ'),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('ลงลายเซ็นต์เจ้าหน้าที่โรงกำจัด'), findsWidgets);
    expect(find.byType(Signature), findsOneWidget);
    expect(find.text('ตกลง'), findsOneWidget);
    expect(find.text('เคลียร์'), findsOneWidget);
    expect(find.text('สมชาย ทดสอบ'), findsOneWidget);
    expect(find.textContaining('กรอกชื่อตัวบรรจง'), findsOneWidget);
  });
}
