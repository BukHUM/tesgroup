import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// แสดงรถ / คนขับ / ทีมจากการเริ่มงาน (read-only)
class HospitalPersonnelStrip extends StatelessWidget {
  const HospitalPersonnelStrip({
    super.key,
    required this.emp,
  });

  final ResultTransectionEMP emp;

  int get _workerCount {
    var fromNames = 0;
    for (final name in [
      emp.worker1name,
      emp.worker2name,
      emp.worker3name,
      emp.worker4name,
      emp.worker5name,
    ]) {
      if (name.trim().isNotEmpty) {
        fromNames++;
      }
    }
    if (fromNames > 0) {
      return fromNames;
    }
    return emp.datas.where((row) => row.dtgroup == 'worker').length;
  }

  @override
  Widget build(BuildContext context) {
    final carLabel = emp.carno.trim().isNotEmpty
        ? emp.carno.trim()
        : (int.tryParse(emp.countCAR) ?? 0) > 0
            ? 'รถ (${emp.countCAR})'
            : '—';
    final driverLabel = emp.drivername.trim().isNotEmpty
        ? emp.drivername.trim()
        : (int.tryParse(emp.countDRIVER) ?? 0) > 0
            ? 'คนขับ (${emp.countDRIVER})'
            : '—';
    final workers = _workerCount;

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.symmetric(horizontal: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: AppTheme.primary50,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppTheme.primary200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              _chip(Icons.local_shipping_outlined, carLabel),
              _chip(Icons.person_outline, driverLabel),
              _chip(Icons.groups_outlined, 'ทีม $workers คน'),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            emp.personnelSource == 'shift'
                ? 'จากการเริ่มงานวันนี้ — ไม่ต้องสแกนซ้ำ'
                : 'ทีมปฏิบัติงาน',
            style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }

  Widget _chip(IconData icon, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 16, color: AppTheme.primary600),
          const SizedBox(width: 4),
          Text(
            label,
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray800),
          ),
        ],
      ),
    );
  }
}
