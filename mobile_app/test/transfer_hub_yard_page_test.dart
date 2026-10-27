import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_yard_page.dart';

/// หน้า "รายการหน้าลาน" — ตรวจเฉพาะส่วนที่ไม่ต้องใช้ API
/// (โหลดไม่ได้ในเทสต์ → ขึ้นข้อความผิดพลาด; ต้องไม่มีส่วนรวมเที่ยวเหลืออยู่)
void main() {
  testWidgets('shows the new title and has no trip-building section', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(theme: AppTheme.light(), home: const TransferHubYardPage()),
    );
    await tester.pump();

    expect(find.text('รายการหน้าลาน'), findsOneWidget);
    expect(find.textContaining('คิวศูนย์พัก'), findsNothing);
    expect(find.textContaining('ถ่ายขึ้นทบ.'), findsNothing);
    expect(find.textContaining('รอรวมเที่ยว'), findsNothing);
    expect(find.textContaining('สร้างเที่ยว'), findsNothing);
  });
}
