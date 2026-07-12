import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// ยืนยันน้ำหนักหลังสแกน QR และวางถังบนเครื่องชั่ง
Future<bool> showConfirmWeighDialog(
  BuildContext context, {
  required String qrCode,
  required String weightKg,
}) async {
  final result = await showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (ctx) => AlertDialog(
      title: Text(
        'ยืนยันน้ำหนัก',
        style: AppTheme.prompt(fontWeight: FontWeight.w700),
      ),
      content: Text(
        'ถัง: $qrCode\n'
        'น้ำหนักชั่ง: $weightKg กก.\n\n'
        'ตรวจสอบน้ำหนักบนเครื่องชั่งให้นิ่งแล้วกด「ยืนยัน」',
        style: AppTheme.prompt(height: 1.45),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(ctx, false),
          child: const Text('ยกเลิก'),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(ctx, true),
          child: const Text('ยืนยันน้ำหนัก'),
        ),
      ],
    ),
  );
  return result == true;
}

/// หลังบันทึกสำเร็จ — ชั่งถังถัดไปหรือจบ
Future<bool> showWeighNextTankDialog(
  BuildContext context, {
  String? detailLine,
}) async {
  final body = detailLine == null || detailLine.trim().isEmpty
      ? 'บันทึกน้ำหนักถังเรียบร้อย\nชั่งถังถัดไปหรือไม่?'
      : 'บันทึกน้ำหนักถังเรียบร้อย\n$detailLine\n\nชั่งถังถัดไปหรือไม่?';
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(
        'บันทึกแล้ว',
        style: AppTheme.prompt(fontWeight: FontWeight.w700),
      ),
      content: Text(
        body,
        style: AppTheme.prompt(height: 1.4),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(ctx, false),
          child: const Text('เสร็จ'),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(ctx, true),
          child: const Text('ชั่งถังถัดไป'),
        ),
      ],
    ),
  );
  return result == true;
}
