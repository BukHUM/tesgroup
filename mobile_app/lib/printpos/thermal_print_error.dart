import 'dart:async';

import 'package:flutter/services.dart';

/// Map Bluetooth / thermal print failures to short Thai UX + log-friendly code.
class ThermalPrintError {
  const ThermalPrintError({
    required this.userMessage,
    required this.code,
    required this.detail,
  });

  /// Short Thai text for alert sheets (no Java stack).
  final String userMessage;

  /// Stable code for server logs e.g. `connect_error`, `timeout`.
  final String code;

  /// Truncated technical detail for remote logs (not shown to users).
  final String detail;

  static ThermalPrintError from(Object error) {
    if (error is TimeoutException) {
      return const ThermalPrintError(
        userMessage:
            'หมดเวลาเชื่อมต่อเครื่องพิมพ์ — เปิดเครื่องพิมพ์ให้ใกล้โทรศัพท์ แล้วลองใหม่',
        code: 'timeout',
        detail: 'TimeoutException',
      );
    }

    if (error is PlatformException) {
      return fromPlatformException(error);
    }

    final text = error.toString();
    final code = _codeFromText(text);
    return ThermalPrintError(
      userMessage: _userMessageForCode(code),
      code: code,
      detail: _shortDetail(text),
    );
  }

  static ThermalPrintError fromPlatformException(PlatformException e) {
    final code = (e.code.trim().isEmpty) ? 'platform_error' : e.code.trim();
    final combined =
        '${e.code} ${e.message ?? ''} ${e.details ?? ''}'.toLowerCase();
    final mappedCode = _codeFromText(combined, fallback: code);
    return ThermalPrintError(
      userMessage: _userMessageForCode(mappedCode),
      code: mappedCode,
      detail: _shortDetail(
        'PlatformException($code, ${e.message}, ${e.details})',
      ),
    );
  }

  static String _codeFromText(String text, {String fallback = 'print_failed'}) {
    final t = text.toLowerCase();
    if (t.contains('connect_error') ||
        t.contains('socket might closed') ||
        t.contains('read ret: -1') ||
        t.contains('read failed') ||
        t.contains('not_connected') ||
        t.contains('not connected')) {
      return 'connect_error';
    }
    if (t.contains('permission') || t.contains('denied')) {
      return 'permission_denied';
    }
    if (t.contains('timeout') || t.contains('timed out')) {
      return 'timeout';
    }
    if (t.contains('not bonded') || t.contains('bond')) {
      return 'not_bonded';
    }
    if (t.contains('bluetooth') && t.contains('off')) {
      return 'bluetooth_off';
    }
    return fallback;
  }

  static String _userMessageForCode(String code) {
    switch (code) {
      case 'connect_error':
        return 'เชื่อมต่อเครื่องพิมพ์ไม่สำเร็จ — ตรวจสอบว่าเครื่องพิมพ์เปิดอยู่ '
            'จับคู่ Bluetooth แล้ว และไม่มีแอปอื่นเชื่อมอยู่ แล้วลองใหม่';
      case 'timeout':
        return 'หมดเวลาเชื่อมต่อเครื่องพิมพ์ — เปิดเครื่องพิมพ์ให้ใกล้โทรศัพท์ แล้วลองใหม่';
      case 'permission_denied':
        return 'ไม่ได้รับสิทธิ์ Bluetooth — อนุญาตการเชื่อมอุปกรณ์ใกล้เคียงในการตั้งค่าแอป';
      case 'not_bonded':
        return 'ยังไม่ได้จับคู่เครื่องพิมพ์ — จับคู่ Bluetooth ใน Settings ของโทรศัพท์ก่อน';
      case 'bluetooth_off':
        return 'Bluetooth ปิดอยู่ — เปิด Bluetooth แล้วลองใหม่';
      default:
        return 'พิมพ์ไม่สำเร็จ — ตรวจสอบเครื่องพิมพ์ Bluetooth แล้วลองใหม่';
    }
  }

  static String _shortDetail(String text) {
    final oneLine = text.replaceAll(RegExp(r'\s+'), ' ').trim();
    if (oneLine.length <= 400) return oneLine;
    return '${oneLine.substring(0, 400)}…';
  }
}
