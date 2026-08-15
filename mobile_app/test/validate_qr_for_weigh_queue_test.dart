import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection_qr_validation.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin_duplicate.dart';

void main() {
  final tankhos = <Map<String, dynamic>>[
    {'qr': 'BIN-1001', 'onsite': 'Z1'},
    {'qr': 'BIN-1002', 'onsite': 'Z1'},
  ];

  test('validateQrForWeighQueue accepts valid tank', () {
    final error = validateQrForWeighQueue(
      qrCode: 'BIN-1001',
      tankhos: tankhos,
      zoneid: 'Z1',
      tankcar: 'Y',
      alreadyQueued: const [],
      isDuplicateInSavedLines: (_) => false,
    );
    expect(error, isNull);
  });

  test('validateQrForWeighQueue rejects already queued', () {
    final error = validateQrForWeighQueue(
      qrCode: 'BIN-1001',
      tankhos: tankhos,
      zoneid: 'Z1',
      tankcar: 'Y',
      alreadyQueued: const ['BIN-1001'],
      isDuplicateInSavedLines: (_) => false,
    );
    expect(error, contains('คิว'));
  });

  test('validateQrForWeighQueue rejects saved duplicate', () {
    final datas = [
      HospTransectionModel(qrcode: 'BIN-1001'),
    ];
    final error = validateQrForWeighQueue(
      qrCode: 'BIN-1001',
      tankhos: tankhos,
      zoneid: 'Z1',
      tankcar: 'Y',
      alreadyQueued: const [],
      isDuplicateInSavedLines: (qr) =>
          ScanQrBinDuplicate.shouldBlockSave(qr, datas, null),
    );
    expect(error, contains('บันทึกแล้ว'));
  });

  test('validateQrForWeighQueue rejects unknown tank when tankcar=Y', () {
    final error = validateQrForWeighQueue(
      qrCode: 'BIN-UNKNOWN',
      tankhos: tankhos,
      zoneid: 'Z1',
      tankcar: 'Y',
      alreadyQueued: const [],
      isDuplicateInSavedLines: (_) => false,
    );
    expect(error, contains('โรงพยาบาล'));
  });

  test('validateQrForWeighQueue skips hospital checks when requested', () {
    final error = validateQrForWeighQueue(
      qrCode: 'BIN-UNKNOWN',
      tankhos: tankhos,
      zoneid: 'Z1',
      tankcar: 'Y',
      alreadyQueued: const [],
      isDuplicateInSavedLines: (_) => false,
      skipHospitalChecks: true,
    );
    expect(error, isNull);
  });
}
