import "package:flutter/material.dart";
import "package:flutter_test/flutter_test.dart";
import "package:flutterapp/collection/customer_confirm_page.dart";
import "package:flutterapp/hospitals/hospitals.model.dart";

void main() {
  HospitalsModel model() {
    final m = HospitalsModel();
    m.hospitalname = "Test Clinic";
    return m;
  }

  testWidgets("PIN field is obscured", (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: CustomerConfirmPage(parameters: model(), transactionId: 1),
      ),
    );
    await tester.pump();
    final field = tester.widget<TextField>(find.byType(TextField));
    expect(field.obscureText, isTrue);
    expect(field.obscuringCharacter, "●");
  });

  testWidgets("absent portal option shows in PIN and signature modes",
      (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: CustomerConfirmPage(parameters: model(), transactionId: 1),
      ),
    );
    await tester.pump();
    expect(find.textContaining("ลูกค้าไม่อยู่หน้างาน"), findsWidgets);

    await tester.pumpWidget(
      MaterialApp(
        home: CustomerConfirmPage(
          parameters: model(),
          transactionId: 1,
          purpose: CustomerConfirmPurpose.unlockSignature,
        ),
      ),
    );
    await tester.pump();
    expect(find.text("ลูกค้าใส่ PIN ก่อนเซ็นต์"), findsOneWidget);
    expect(find.textContaining("ลูกค้าไม่อยู่หน้างาน"), findsWidgets);
  });
}
