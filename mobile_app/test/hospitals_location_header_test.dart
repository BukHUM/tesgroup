import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospitals_location_header.dart';
import 'package:flutterapp/theme/app_theme.dart';

void main() {
  testWidgets('HospitalsLocationHeader shows location and radius control', (
    tester,
  ) async {
    double? selected;

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: StatefulBuilder(
            builder: (context, setState) {
              return HospitalsLocationHeader(
                locationLabel: 'บางเสาธง, สมุทรปราการ',
                locationReady: true,
                searchRadiusKm: selected,
                onRadiusChanged: (km) => setState(() => selected = km),
              );
            },
          ),
        ),
      ),
    );

    expect(find.text('เลือกปลายทางเก็บขน'), findsNothing);
    expect(find.text('ตำแหน่งของคุณ'), findsOneWidget);
    expect(find.text('บางเสาธง, สมุทรปราการ'), findsOneWidget);
    expect(find.text('รัศมีค้นหา'), findsOneWidget);
    expect(find.text('ทั้งหมด'), findsOneWidget);

    await tester.tap(find.text('ทั้งหมด'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('25 กม.').last);
    await tester.pumpAndSettle();
    expect(selected, 25);
  });
}
