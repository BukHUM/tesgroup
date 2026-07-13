import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory/factory_weigh_picker.dart';
import 'package:flutterapp/theme/app_theme.dart';

void main() {
  testWidgets('selection field shows factory icon and step label', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FactoryWeighSelectionField(
            step: 1,
            label: 'โรงกำจัด',
            value: 'ศูนย์ทดสอบ',
            placeholder: 'เลือก',
            hint: '2 รายการ · 1 คัน',
            icon: FactoryWeighIcons.factory,
            accentColor: AppTheme.primary800,
            enabled: true,
            onTap: () {},
          ),
        ),
      ),
    );

    expect(find.text('ขั้น 1'), findsOneWidget);
    expect(find.text('โรงกำจัด'), findsOneWidget);
    expect(find.text('ศูนย์ทดสอบ'), findsOneWidget);
    expect(find.text('2 รายการ · 1 คัน'), findsOneWidget);
    expect(find.byIcon(FactoryWeighIcons.factory), findsOneWidget);
  });

  testWidgets('selection field shows truck icon for collection vehicle', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: FactoryWeighSelectionField(
            step: 2,
            label: 'รถเก็บขน',
            value: '84-3120',
            placeholder: 'เลือกรถ',
            hint: 'รถเก็บขน · 1 รายการ',
            icon: FactoryWeighIcons.truck,
            accentColor: AppTheme.warningDark,
            enabled: true,
            onTap: () {},
          ),
        ),
      ),
    );

    expect(find.text('รถเก็บขน'), findsWidgets);
    expect(find.text('84-3120'), findsOneWidget);
    expect(find.byIcon(FactoryWeighIcons.truck), findsOneWidget);
  });
}
