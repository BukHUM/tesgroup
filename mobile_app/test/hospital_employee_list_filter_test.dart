import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/hospital_employee_list_filter.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/services/mobile_config_service.dart';

HospitalsModel _row({
  required String id,
  required String driverId,
}) {
  return HospitalsModel(
    id: id,
    docdate: '2026-08-15',
    status: 'pending',
    sumwg: '0',
    tankhos: '0',
    qty: '0',
    tankcar: '',
    driverId: driverId,
  );
}

void main() {
  setUp(() {
    MobileConfigService.instance.replaceConfigForTesting(
      MobileRemoteConfig(
        configVersion: 1,
        flags: MobileRemoteConfigFlags.fromJson({
          'demo_mode_active': true,
          'bypass_work_route_scope': false,
        }),
        features: MobileRemoteConfigFeatures.defaults(),
        messages: MobileRemoteConfigMessages.defaults(),
        userOverrides: MobileRemoteConfigUserOverrides.defaults(),
        homeLayout: MobileHomeLayout.defaults(),
        departurePrerequisites: MobileDeparturePrerequisites.defaults(),
        signModes: MobileSignModes.defaults(),
      ),
    );
  });

  test('demo mode still filters list to assigned employee when not server-scoped', () {
    final items = [
      _row(id: '1', driverId: '10'),
      _row(id: '2', driverId: '99'),
    ];

    final filtered = filterHospitalListForLoggedInUser(
      items,
      userinfo: {'id': 10, 'mobile_super_user': 0},
      apiEmployeeScoped: false,
    );

    expect(filtered.map((e) => e.id), ['1']);
  });

  test('super admin keeps full list in demo mode', () {
    final items = [
      _row(id: '1', driverId: '10'),
      _row(id: '2', driverId: '99'),
    ];

    final filtered = filterHospitalListForLoggedInUser(
      items,
      userinfo: {'id': 1, 'mobile_super_user': 1},
      apiEmployeeScoped: false,
    );

    expect(filtered.length, 2);
  });
}
