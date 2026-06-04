import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:intl/intl.dart';

const List<String> kHomeThaiMonthsShort = [
  'ม.ค.',
  'ก.พ.',
  'มี.ค.',
  'เม.ย.',
  'พ.ค.',
  'มิ.ย.',
  'ก.ค.',
  'ส.ค.',
  'ก.ย.',
  'ต.ค.',
  'พ.ย.',
  'ธ.ค.',
];

String formatHomeThaiDate(DateTime d) {
  final m = d.month;
  final month = (m >= 1 && m <= 12) ? kHomeThaiMonthsShort[m - 1] : '$m';
  return '${d.day} $month ${d.year + 543}';
}

DateTime? parseServerDateTimePayload(dynamic data) {
  if (data == null) return null;
  String? s;
  if (data is Map) {
    s = data['serverDate']?.toString() ?? data['server_datetime']?.toString();
  } else if (data is List && data.isNotEmpty) {
    final row = data.first;
    if (row is Map) {
      s = row['serverDate']?.toString() ?? row['server_datetime']?.toString();
    }
  }
  if (s == null || s.trim().isEmpty) return null;
  final t = s.trim();
  return DateTime.tryParse(t) ?? DateTime.tryParse(t.replaceFirst(' ', 'T'));
}

/// Server time + 1s local tick for the home screen.
class HomeServerClock {
  HomeServerClock() : notifier = ValueNotifier<DateTime>(DateTime(1900, 1, 1));

  final ValueNotifier<DateTime> notifier;
  Timer? _localTimer;
  bool hasError = true;

  void reset() {
    notifier.value = DateTime(1900, 1, 1);
    hasError = true;
  }

  void dispose() {
    _localTimer?.cancel();
    notifier.dispose();
  }

  void scheduleLocalTick(void Function() onTick) {
    _localTimer?.cancel();
    notifier.value = notifier.value.add(const Duration(seconds: 1));
    _localTimer = Timer(const Duration(seconds: 1), onTick);
  }

  Future<void> fetchFromServer(BuildContext context) async {
    final sv = Services();
    sv.showLoading = false;
    sv.apiUrl = 'api/getdatetime';
    try {
      final value = await sv.getData(<String, dynamic>{}, context, null);
      if (!context.mounted) return;
      final sc = value['statusCode'];
      final ok = sc == 200 || sc == '200';
      if (!ok) {
        hasError = true;
        return;
      }
      final res = MapHTTP.fromJson(value as Map<String, dynamic>);
      if (res.statusCode != '200') {
        hasError = true;
        return;
      }
      final parsed = parseServerDateTimePayload(res.body.data);
      if (parsed == null) {
        hasError = true;
        return;
      }
      hasError = false;
      notifier.value = parsed;
    } catch (onError) {
      hasError = true;
      if (!context.mounted) return;
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('ไม่สามารถดึงเวลาจากเซิร์ฟเวอร์'),
          content: Text(onError.toString()),
          actions: <Widget>[
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('OK'),
            ),
          ],
        ),
      );
    }
  }
}

/// Clock card under the home top bar.
class HomeCurrentTimeCard extends StatelessWidget {
  const HomeCurrentTimeCard({
    super.key,
    required this.clock,
  });

  final HomeServerClock clock;

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<DateTime>(
      valueListenable: clock.notifier,
      builder: (context, value, __) {
        final waiting = clock.hasError;
        final timeStr = DateFormat('HH:mm:ss').format(value);
        final dateStr = formatHomeThaiDate(value);
        return Padding(
          padding: const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
          ),
          child: Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(color: AppTheme.gray200),
              boxShadow: AppTheme.cardShadow,
            ),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            child: Row(
              children: [
                const Icon(
                  Icons.schedule_rounded,
                  size: 20,
                  color: AppTheme.primary600,
                ),
                const SizedBox(width: 8),
                Text(
                  waiting ? '--:--:--' : timeStr,
                  style: AppTheme.prompt(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.gray800,
                  ),
                ),
                const Spacer(),
                Text(
                  waiting ? 'รอเวลาเซิร์ฟเวอร์…' : dateStr,
                  style: AppTheme.prompt(
                    fontSize: 13,
                    color: waiting ? AppTheme.error : AppTheme.gray600,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
