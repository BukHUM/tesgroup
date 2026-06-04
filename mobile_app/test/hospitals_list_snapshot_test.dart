import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospitals_list_snapshot.dart';

void main() {
  group('HospitalListParser.responseTrusted', () {
    test('accepts backlog from previous calendar year', () {
      final body = {
        'fnsuccess': true,
        'user_id': 1,
        'employee_scoped': true,
        'server_today': '2026-06-04',
        'data': [
          {'doc_date': '2026-06-04', 'driver_id': 1},
          {'doc_date': '2025-12-01', 'driver_id': 1},
        ],
      };
      expect(HospitalListParser.responseTrusted(body, 1), isTrue);
    });

    test('scoped API accepts old backlog rows', () {
      final body = {
        'fnsuccess': true,
        'user_id': 1,
        'employee_scoped': true,
        'server_today': '2026-06-04',
        'data': [
          {'doc_date': '2023-01-01', 'driver_id': 1},
        ],
      };
      expect(HospitalListParser.responseTrusted(body, 1), isTrue);
    });

    test('rejects multi-year legacy dump without scope flags', () {
      final body = {
        'fnsuccess': true,
        'server_today': '2026-06-04',
        'data': [
          {'doc_date': '2023-01-01', 'driver_id': 1},
        ],
      };
      expect(HospitalListParser.responseTrusted(body, 1), isFalse);
    });
  });
}
