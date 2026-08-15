import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/signature/signature_preview.dart';
import 'package:signature/signature.dart';

void main() {
  test('hos type display name is customer/staff', () {
    expect(
      SignaturePreviewList.typeDisplayName('hos'),
      'ลูกค้า/เจ้าหน้าที่',
    );
  });

  testWidgets('customer signature page hides preview and shows hospital header', (
    tester,
  ) async {
    await tester.binding.setSurfaceSize(const Size(400, 900));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    await tester.pumpWidget(
      MaterialApp(
        home: SignaturePage(
          parameters: HospitalsModel(
            id: '11',
            hospitalname: 'เคเบิล คลินิกเวชกรรม',
          ),
          signatueType: 'hos',
          resultTransectionEMP: ResultTransectionEMP(),
        ),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 20));

    expect(find.textContaining('ลูกค้า/เจ้าหน้าที่'), findsWidgets);
    expect(find.text('เคเบิล คลินิกเวชกรรม'), findsOneWidget);
    expect(find.byIcon(Icons.local_hospital_outlined), findsOneWidget);
    expect(find.byType(Signature), findsOneWidget);
    expect(find.text('ยังไม่มีลายเซ็น'), findsNothing);
    expect(find.text('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล'), findsNothing);
  });
}
