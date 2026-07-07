import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight_hospital_ui.dart';

void main() {
  testWidgets('hospital picker shows prefixed list rows like manual search', (tester) async {
    final controller = TextEditingController();
    addTearDown(controller.dispose);

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FirstWeightHospitalPickerBody(
            dataType: 'hos',
            isLoading: false,
            items: [
              FirstWeightHospitalModel(hospitalname: 'รพ.ทดสอบ'),
            ],
            searchController: controller,
            onSearchChanged: (_) {},
            onItemTap: (_) {},
          ),
        ),
      ),
    );

    expect(find.text('รพ: รพ.ทดสอบ'), findsOneWidget);
    expect(find.byIcon(Icons.local_hospital_outlined), findsOneWidget);
    expect(find.byIcon(Icons.chevron_right_rounded), findsOneWidget);
    expect(find.textContaining('เลือกโรงพยาบาล'), findsOneWidget);
  });

  testWidgets('onsite picker uses route icon and label', (tester) async {
    final controller = TextEditingController();
    addTearDown(controller.dispose);

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FirstWeightHospitalPickerBody(
            dataType: 'onsite',
            isLoading: false,
            items: [
              FirstWeightHospitalModel(
                hospitalname: 'สาย A',
                onsitename: 'ภาคเหนือ',
              ),
            ],
            searchController: controller,
            onSearchChanged: (_) {},
            onItemTap: (_) {},
          ),
        ),
      ),
    );

    expect(find.text('สาย: สาย A · ภาคเหนือ'), findsOneWidget);
    expect(find.byIcon(Icons.alt_route_rounded), findsOneWidget);
  });
}
