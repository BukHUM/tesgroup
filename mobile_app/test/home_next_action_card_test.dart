import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/cache/home_stats_cache.dart';
import 'package:flutterapp/home/home_menu.dart';
import 'package:flutterapp/home/home_next_action.dart';
import 'package:flutterapp/home/home_next_action_card.dart';
import 'package:flutterapp/theme/app_theme.dart';

HomeCollectionStatsSnapshot _stats({
  int total = 8,
  int completed = 3,
  int inProgress = 1,
  int remaining = 4,
  int pendingBacklog = 0,
  int hospitalsDue = 5,
  int? pendingEquipment,
  HomeActiveShipment? shipment,
}) {
  return HomeCollectionStatsSnapshot(
    statDate: '2026-10-27',
    total: total,
    completed: completed,
    inProgress: inProgress,
    remaining: remaining,
    overdue: 0,
    scheduledDue: 0,
    pendingBacklog: pendingBacklog,
    hospitalsDue: hospitalsDue,
    endDayPendingEquipment: pendingEquipment,
    activeShipment: shipment,
    updatedAt: DateTime(2026, 10, 27, 9, 41),
  );
}

void main() {
  var retried = 0;

  Future<void> pumpCard(
    WidgetTester tester, {
    required HomeNextActionKind? kind,
    HomeCollectionStatsSnapshot? stats,
    bool loading = false,
    bool error = false,
    bool blockToday = true,
    Map<String, dynamic> userinfo = const {'full_name': 'ธนพล ศรีสุข'},
  }) async {
    retried = 0;
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: Scaffold(
          body: SingleChildScrollView(
            child: HomeNextActionCard(
              kind: kind,
              stats: stats,
              loading: loading,
              error: error,
              blockTodayWhenBacklog: blockToday,
              onRetry: () => retried++,
              actions: HomeMenuActions(
                userinfo: userinfo,
                isNeedCheckIN: kind == HomeNextActionKind.checkIn,
                onCheckInResult: (_) {},
              ),
            ),
          ),
        ),
      ),
    );
  }

  testWidgets('check-in card keeps the gate reason', (tester) async {
    await pumpCard(
      tester,
      kind: HomeNextActionKind.checkIn,
      userinfo: const {
        'needs_checkin_gate': 1,
        'checkin_diff_hh': '20',
        'checkin_stale_hours': 4,
        'checkin_gate_mode': 'last_active_hours',
      },
    );
    expect(find.text('กรุณาสแกนบัตรพนักงานเพื่อทำงานต่อ'), findsOneWidget);
    expect(find.textContaining('20 ชม.'), findsOneWidget);
    expect(find.text('สแกนบัตรเข้างาน'), findsOneWidget);
  });

  testWidgets('progress card shows today numbers', (tester) async {
    await pumpCard(
      tester,
      kind: HomeNextActionKind.collectionProgress,
      stats: _stats(),
    );
    expect(find.text('3'), findsOneWidget);
    expect(find.text('จาก 8 รายการเสร็จแล้ว'), findsOneWidget);
    expect(find.text('กำลังเก็บ'), findsOneWidget);
    expect(find.text('ยังไม่เริ่ม'), findsOneWidget);
    expect(find.text('รพ. ที่ต้องไป'), findsOneWidget);
    expect(find.text('ไปที่รายการเก็บขน'), findsOneWidget);
  });

  testWidgets('backlog copy follows the block-today setting', (tester) async {
    await pumpCard(
      tester,
      kind: HomeNextActionKind.backlog,
      stats: _stats(pendingBacklog: 2),
    );
    expect(find.text('มีงานค้างจากวันก่อน 2 รายการ'), findsOneWidget);
    expect(find.text('ต้องทำก่อน'), findsOneWidget);

    await pumpCard(
      tester,
      kind: HomeNextActionKind.backlog,
      stats: _stats(pendingBacklog: 2),
      blockToday: false,
    );
    expect(find.text('งานค้าง'), findsOneWidget);
    expect(
      find.textContaining('เคลียร์งานค้างไปพร้อมกับงานของวันนี้'),
      findsOneWidget,
    );
  });

  testWidgets('transfer card shows the driver trip', (tester) async {
    await pumpCard(
      tester,
      kind: HomeNextActionKind.transferShipment,
      stats: _stats(
        shipment: const HomeActiveShipment(
          shipmentId: 9,
          tripLabel: 'TS-2610270001',
          status: 'draft',
          statusLabel: 'รอออกเดินทาง',
          destination: 'โรงกำจัดบางปู',
          headCarNo: '70-1234',
          trailerCarNo: '70-5678',
          itemsCount: 3,
          manifestTotalKg: 230.5,
        ),
      ),
    );
    expect(find.text('TS-2610270001'), findsOneWidget);
    expect(find.text('รอออกเดินทาง'), findsOneWidget);
    expect(find.text('โรงกำจัดบางปู'), findsOneWidget);
    expect(find.text('หัว 70-1234 · พ่วง 70-5678'), findsOneWidget);
    expect(find.text('3 รายการ · 230.50 กก.'), findsOneWidget);
  });

  testWidgets('end-of-day card counts equipment not checked out', (
    tester,
  ) async {
    await pumpCard(
      tester,
      kind: HomeNextActionKind.endOfDay,
      stats: _stats(
        completed: 8,
        inProgress: 0,
        remaining: 0,
        pendingEquipment: 3,
      ),
    );
    expect(find.text('เก็บขนครบแล้ว 8/8 รายการ'), findsOneWidget);
    expect(
      find.textContaining('ยังไม่ได้เช็คเอาท์อุปกรณ์ 3 ชิ้น'),
      findsOneWidget,
    );
    expect(find.text('ปิดงาน / คืนอุปกรณ์'), findsOneWidget);
  });

  testWidgets('loading shows skeleton, error offers retry', (tester) async {
    await pumpCard(tester, kind: null, loading: true);
    expect(find.bySemanticsLabel('กำลังโหลดสถานะงาน'), findsOneWidget);

    await pumpCard(tester, kind: null, error: true);
    expect(find.text('โหลดสถานะงานไม่ได้'), findsOneWidget);
    expect(find.text('เมนูด้านล่างยังใช้งานได้ตามปกติ'), findsOneWidget);
    await tester.tap(find.text('ลองอีกครั้ง'));
    expect(retried, 1);
  });

  testWidgets('no-work card offers reload', (tester) async {
    await pumpCard(
      tester,
      kind: HomeNextActionKind.noWork,
      stats: _stats(total: 0, completed: 0, inProgress: 0, remaining: 0),
    );
    expect(find.text('วันนี้ยังไม่มีงานเก็บขน'), findsOneWidget);
    await tester.tap(find.text('โหลดใหม่'));
    expect(retried, 1);
  });

  testWidgets('cards fit at 360 wide with large text', (tester) async {
    tester.view.physicalSize = const Size(360, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MediaQuery(
        data: const MediaQueryData(
          size: Size(360, 900),
          textScaler: TextScaler.linear(2),
        ),
        child: MaterialApp(
          theme: AppTheme.light(),
          home: Scaffold(
            body: SingleChildScrollView(
              child: HomeNextActionCard(
                kind: HomeNextActionKind.collectionProgress,
                stats: _stats(),
                loading: false,
                error: false,
                onRetry: () {},
                actions: HomeMenuActions(
                  userinfo: const {},
                  isNeedCheckIN: false,
                  onCheckInResult: (_) {},
                ),
              ),
            ),
          ),
        ),
      ),
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets('action button grows with text size instead of clipping', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 1400);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    Future<(double button, double text)> measure(double scale) async {
      await tester.pumpWidget(
        MediaQuery(
          data: MediaQueryData(
            size: const Size(360, 1400),
            textScaler: TextScaler.linear(scale),
          ),
          child: MaterialApp(
            theme: AppTheme.light(),
            home: Scaffold(
              body: SingleChildScrollView(
                child: HomeNextActionCard(
                  kind: HomeNextActionKind.backlog,
                  stats: _stats(pendingBacklog: 41),
                  loading: false,
                  error: false,
                  onRetry: () {},
                  actions: HomeMenuActions(
                    userinfo: const {},
                    isNeedCheckIN: false,
                    onCheckInResult: (_) {},
                  ),
                ),
              ),
            ),
          ),
        ),
      );
      final button = tester.getSize(find.byType(FilledButton)).height;
      final text = tester.getSize(find.text('ดูงานค้าง')).height;
      return (button, text);
    }

    final normal = await measure(1);
    expect(normal.$1, greaterThanOrEqualTo(48));
    expect(normal.$2, lessThanOrEqualTo(normal.$1));

    // ตัวอักษรระบบใหญ่ — ปุ่มต้องสูงขึ้นจนมีที่พอสำหรับข้อความ (เดิมสูงตายตัว 48 → ถูกตัด)
    final large = await measure(2);
    expect(large.$1, greaterThan(48));
    expect(large.$1, greaterThanOrEqualTo(large.$2 + 24));
    expect(tester.takeException(), isNull);
  });
}
