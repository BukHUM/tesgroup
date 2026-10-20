import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.page.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_checklist_logic.dart';
import 'package:flutterapp/home/home_checkin_gate.dart';
import 'package:flutterapp/endofday/end_of_day_page.dart';
import 'package:flutterapp/factory/factory.page.dart';
import 'package:flutterapp/factory_visit/factory_visit_list_page.dart';
import 'package:flutterapp/firstweight/firstweight.page.dart';
import 'package:flutterapp/home/testshare.dart';
import 'package:flutterapp/hospitals/hospitals.page.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_haul_page.dart';
import 'package:flutterapp/transfer_hub/transfer_hub_yard_page.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:font_awesome_flutter/font_awesome_flutter.dart';

/// Main menu column on the home screen (check-in gate or full menu).
class HomeMainMenuColumn extends StatelessWidget {
  const HomeMainMenuColumn({
    super.key,
    required this.userinfo,
    required this.isNeedCheckIN,
    required this.onCheckInResult,
  });

  final dynamic userinfo;
  final bool isNeedCheckIN;
  final void Function(bool needCheckIn) onCheckInResult;

  @override
  Widget build(BuildContext context) {
    if (isNeedCheckIN && MobileAppPolicy.isMenuEnabled('checkin_prepare')) {
      return _checkInTile(context);
    }

    final items = <Widget>[];
    if (MobileAppPolicy.isMenuEnabled('collection')) {
      items.add(_hospitalTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('factory')) {
      items.add(_factoryTile(context));
    }
    // แยกจาก factory — ตั้งค่า Home ต่อบทบาทเปิดได้ทีละปุ่ม (อย่าซ่อนเมื่อ factory เปิด)
    if (MobileAppPolicy.isMenuEnabled('factory_visit')) {
      items.add(_factoryVisitTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('transfer_hub')) {
      items.add(_transferHubTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('transfer_haul')) {
      items.add(_transferHaulTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('checkin_prepare')) {
      items.add(_checkInTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('tank_change')) {
      items.add(_changeRequestTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('first_weight')) {
      items.add(_firstWeightTile(context));
    }
    if (MobileAppPolicy.isMenuEnabled('end_of_day')) {
      items.add(_endOfDayTile(context));
    }

    if (items.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(16),
          child: Text(
            'ไม่มีเมนูที่เปิดใช้งาน — ติดต่อผู้ดูแลระบบ',
            textAlign: TextAlign.center,
          ),
        ),
      );
    }

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: items,
    );
  }

  Widget _checkInTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuCheckIn,
      onPressed: () {
        final needBeforeRoute = isNeedCheckIN;
        Navigator.of(context)
            .push(
              MaterialPageRoute(
                builder: (_) => CheckInPrepare(userinfo: userinfo),
              ),
            )
            .then((Object? res) {
          onCheckInResult(resolveCheckInAfterPop(res, needBeforeRoute));
          if (!context.mounted) {
            return;
          }
          if (res == kCheckInPrepareGoCollection &&
              MobileAppPolicy.isMenuEnabled('collection')) {
            Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => Hospitals(userinfo: userinfo),
              ),
            );
          }
        });
      },
      label: 'สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ',
      icon: FontAwesomeIcons.idCard.data,
    );
  }

  Widget _firstWeightTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFirstWeight,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => FirstWeight(paramsdatatype: ''),
          ),
        );
      },
      label: 'เก็บน้ำหนักถังครั้งแรก',
      icon: FontAwesomeIcons.weightScale.data,
    );
  }

  Widget _hospitalTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuHospital,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => Hospitals(userinfo: userinfo),
          ),
        );
      },
      label: 'รายการเก็บขน',
      icon: FontAwesomeIcons.hospital.data,
    );
  }

  Widget _factoryTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFactory,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => FactoryPage(userinfo: userinfo),
          ),
        );
      },
      label: 'รายการส่งมูลฝอยโรงงานเผา',
      icon: FontAwesomeIcons.industry.data,
    );
  }

  Widget _factoryVisitTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFactory,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => const FactoryVisitListPage()),
        );
      },
      label: 'รายการที่โรงกำจัด',
      icon: FontAwesomeIcons.weightScale.data,
    );
  }

  Widget _transferHubTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFirstWeight,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => const TransferHubYardPage()),
        );
      },
      label: 'คิวศูนย์พัก / ถ่ายขึ้นทบ.',
      icon: FontAwesomeIcons.boxesStacked.data,
    );
  }

  Widget _transferHaulTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuFactory,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => const TransferHubHaulPage()),
        );
      },
      label: 'เที่ยวส่งต่อ (ทีมลาก)',
      icon: FontAwesomeIcons.truck.data,
    );
  }

  Widget _endOfDayTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.checkout,
      onPressed: () {
        Navigator.of(context)
            .push(
              MaterialPageRoute(
                builder: (_) => EndOfDayPage(userinfo: userinfo),
              ),
            )
            .then((Object? res) {
          // จบวัน — ล็อกเมนูใหม่เฉพาะพนักงานขับรถ/เก็บขน
          if (res == true &&
              MobileAppPolicy.requiresTripCheckinGate(userinfo)) {
            onCheckInResult(true);
          }
        });
      },
      label: 'ปิดงาน / คืนอุปกรณ์',
      icon: FontAwesomeIcons.doorOpen.data,
    );
  }

  Widget _changeRequestTile(BuildContext context) {
    return TesHomeMenuTile(
      compact: true,
      gradientColors: AppGradients.homeMenuChangeRequest,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => ReqChangePosPage()),
        );
      },
      label: 'ร้องขอเปลี่ยนข้อมูลถัง',
      icon: FontAwesomeIcons.penToSquare.data,
    );
  }
}

/// Legacy tiles kept for reuse (not on default home menu).
class HomeExtraMenuTiles {
  HomeExtraMenuTiles._();

  static Widget savePositionTile(BuildContext context) {
    return TesHomeMenuTile(
      gradientColors: AppGradients.position,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => FirstWeight(paramsdatatype: 'setposition'),
          ),
        );
      },
      label: 'ระบุสถานที่เก็บถัง',
      icon: FontAwesomeIcons.locationDot.data,
    );
  }

  static Widget damagedBinTile(BuildContext context) {
    return TesHomeMenuTile(
      gradientColors: AppGradients.damage,
      onPressed: () {
        Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => TestShare()),
        );
      },
      label: 'แจ้งถังชำรุดเสียหาย / จำหน่ายถัง',
      icon: FontAwesomeIcons.triangleExclamation.data,
    );
  }
}
