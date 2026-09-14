import "package:flutter/material.dart";
import "package:flutter_test/flutter_test.dart";
import "package:flutterapp/collection/customer_confirm_page.dart";
import "package:flutterapp/hospitals/hospitals.model.dart";

void main() {
  testWidgets("PIN field is obscured", (tester) async {
    final model = HospitalsModel();
    model.hospitalname = "Test Clinic";
    await tester.pumpWidget(
      MaterialApp(
        home: CustomerConfirmPage(parameters: model, transactionId: 1),
      ),
    );
    await tester.pump();
    final field = tester.widget<TextField>(find.byType(TextField));
    expect(field.obscureText, isTrue);
    expect(field.obscuringCharacter, "●");
  });
}
