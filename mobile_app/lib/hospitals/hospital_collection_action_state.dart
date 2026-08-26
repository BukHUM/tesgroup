import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';

/// ระยะปุ่มในการ์ด — สอดคล้อง [docs/MOBILE_HOSPITAL_CARD_ACTIONS.md]
enum HospitalCardActionPhase { notStarted, enRoute, atHospital, legFinished }

/// สถานะปุ่มต่อการ์ด (แสดง / กดได้)
class HospitalCollectionActionUi {
  const HospitalCollectionActionUi({
    required this.phase,
    required this.showDepart,
    required this.enableDepart,
    required this.showMap,
    required this.enableMap,
    required this.showCheckIn,
    required this.enableCheckIn,
    required this.showUnload,
    required this.enableUnload,
    required this.showCollect,
    required this.enableCollect,
    required this.showCheckOut,
    required this.enableCheckOut,
    this.showReprint = false,
    this.enableReprint = false,
    this.checkOutSubtitle,
    this.departLabel,
    this.departSubtitle,
    this.workBlockedHint,
    this.collectLabel,
    this.collectSubtitle,
    this.showCancelRequest = false,
    this.enableCancelRequest = false,
    this.cancelPending = false,
  });

  final HospitalCardActionPhase phase;
  final bool showDepart;
  final bool enableDepart;
  final bool showMap;
  final bool enableMap;
  final bool showCheckIn;
  final bool enableCheckIn;
  final bool showUnload;
  final bool enableUnload;
  final bool showCollect;
  final bool enableCollect;
  final bool showCheckOut;
  final bool enableCheckOut;
  final bool showReprint;
  final bool enableReprint;
  final String? checkOutSubtitle;
  final String? departLabel;
  final String? departSubtitle;

  /// คำอธิบายเมื่อนำถังลง/เก็บขนยังกดไม่ได้
  final String? workBlockedHint;

  /// ปุ่มหลักหลังเช็คอิน — โหมดถุงเป็น「ชั่งถุง」
  final String? collectLabel;
  final String? collectSubtitle;
  final bool showCancelRequest;
  final bool enableCancelRequest;
  final bool cancelPending;

  bool get hasAnyAction =>
      showDepart ||
      showMap ||
      showCheckIn ||
      showUnload ||
      showCollect ||
      showCheckOut ||
      showReprint ||
      showCancelRequest ||
      cancelPending;
}

/// รายการที่ยังเปิดขาเดินทาง (ยังไม่เช็คเอาท์จาก รพ.)
bool isOpenHospitalDepartureLeg(HospitalsModel e) {
  if (e.isCompleted) {
    return false;
  }
  final s = e.status.trim().toLowerCase();
  if (s == 'en_route_factory' || s == 'completed') {
    return false;
  }
  if (s == 'departing' || s == 'in_progress') {
    return true;
  }
  if (DriverLocationTrackService.instance.isTrackingTransaction(e.id)) {
    return true;
  }
  return e.hasDeparted && !e.hasCheckedIn;
}

/// รายการที่เช็คอินแล้วแต่ยังไม่เช็คเอาท์ (ล็อกการ์ดอื่น)
bool isOpenHospitalAtSiteLeg(HospitalsModel e) {
  if (e.isCompleted) {
    return false;
  }
  final s = e.status.trim().toLowerCase();
  if (s == 'en_route_factory' || s == 'completed') {
    return false;
  }
  return e.hasCheckedIn && s == 'in_progress';
}

/// id รายการที่กำลังดำเนินขาเดินทาง/อยู่ที่ รพ. (ยังไม่เช็คเอาท์)
String? resolveActiveDepartureTransactionId(List<HospitalsModel> items) {
  final trackingId = DriverLocationTrackService.instance.activeTransactionId
      ?.trim();
  if (trackingId != null && trackingId.isNotEmpty) {
    for (final e in items) {
      if (e.id == trackingId &&
          (isOpenHospitalDepartureLeg(e) || isOpenHospitalAtSiteLeg(e))) {
        return e.id;
      }
    }
  }

  for (final e in items) {
    if (isOpenHospitalAtSiteLeg(e) || isOpenHospitalDepartureLeg(e)) {
      return e.id;
    }
  }
  return null;
}

HospitalCardActionPhase phaseFor(HospitalsModel d) {
  final s = d.status.trim().toLowerCase();
  if (d.isCompleted || s == 'completed' || s == 'en_route_factory') {
    return HospitalCardActionPhase.legFinished;
  }
  if (d.hasCheckedIn || s == 'in_progress') {
    return HospitalCardActionPhase.atHospital;
  }
  if (d.hasDeparted ||
      s == 'departing' ||
      DriverLocationTrackService.instance.isTrackingTransaction(d.id)) {
    return HospitalCardActionPhase.enRoute;
  }
  return HospitalCardActionPhase.notStarted;
}

/// พร้อมเช็คเอาท์ — ชั่ง + รูป + PIN (จาก API checkout_ready)
bool isHospitalWorkReadyForCheckout(HospitalsModel d) {
  if (!d.hasCheckedIn) {
    return false;
  }
  if (d.checkoutHint.isNotEmpty) {
    return d.checkoutReady;
  }
  final sumKg = double.tryParse(d.sumwg.trim()) ?? 0;
  if (sumKg > 0) {
    return true;
  }
  final tanks = int.tryParse(d.tankhos.trim()) ?? 0;
  final planned = int.tryParse(d.transactionQty.trim()) ?? 0;
  return planned > 0 && tanks > 0;
}

String checkoutSubtitleFor(HospitalsModel d) {
  if (isHospitalWorkReadyForCheckout(d)) {
    if (MobileAppPolicy.showLineCustomerNotices()) {
      return 'แจ้ง LINE ประเมิน';
    }
    return 'พร้อมเช็คเอาท์';
  }
  if (d.checkoutHint.trim().isNotEmpty) {
    return d.checkoutHint.trim();
  }
  return 'ชั่ง + รูป + ลูกค้าและ TES (ลำดับใดก็ได้) ก่อนเช็คเอาท์';
}

HospitalCollectionActionUi buildHospitalCollectionActionUi({
  required HospitalsModel d,
  required String? activeDepartureTransactionId,
  required bool withinCheckInRadius,
  required bool checkingProximity,
  bool bypassProximity = false,
  bool departureAllowed = true,
  String? departureMissingSubtitle,
  bool readOnlyMonitor = false,

  /// Super Admin / Demo — เปิดดูรายละเอียดรายการหลังจบขาได้
  bool allowFinishedReview = false,

  /// ผู้ใช้ mobile ทุกบทบาท — พิมพ์สลิปซ้ำหลังจบขาได้
  bool allowFinishedReprint = false,
}) {
  final phase = phaseFor(d);
  if (readOnlyMonitor) {
    final canReprint =
        phase == HospitalCardActionPhase.legFinished && allowFinishedReprint;
    return HospitalCollectionActionUi(
      phase: phase,
      showDepart: false,
      enableDepart: false,
      showMap: false,
      enableMap: false,
      showCheckIn: false,
      enableCheckIn: false,
      showUnload: false,
      enableUnload: false,
      showCollect: false,
      enableCollect: false,
      showCheckOut: false,
      enableCheckOut: false,
      showReprint: canReprint,
      enableReprint: canReprint,
    );
  }

  final tracking = DriverLocationTrackService.instance.isTrackingTransaction(
    d.id,
  );
  final departDone = d.hasDeparted || tracking;
  final otherActive =
      activeDepartureTransactionId != null &&
      activeDepartureTransactionId != d.id;
  final isBagOnly = TransactionCollectionMode.isBagOnly(d.tankcar);
  final showUnloadForCard = !isBagOnly;

  if (d.tripLocked && phase != HospitalCardActionPhase.legFinished) {
    return HospitalCollectionActionUi(
      phase: phase,
      showDepart: true,
      enableDepart: false,
      departLabel: 'รอเที่ยวก่อน',
      departSubtitle: d.tripLockMessage,
      showMap: false,
      enableMap: false,
      showCheckIn: false,
      enableCheckIn: false,
      showUnload: showUnloadForCard,
      enableUnload: false,
      showCollect: true,
      enableCollect: false,
      collectLabel: isBagOnly ? 'ชั่งถุง' : 'เก็บขน',
      showCheckOut: false,
      enableCheckOut: false,
      workBlockedHint: d.tripLockMessage,
    );
  }

  switch (phase) {
    case HospitalCardActionPhase.legFinished:
      if (!allowFinishedReview && !allowFinishedReprint) {
        return const HospitalCollectionActionUi(
          phase: HospitalCardActionPhase.legFinished,
          showDepart: false,
          enableDepart: false,
          showMap: false,
          enableMap: false,
          showCheckIn: false,
          enableCheckIn: false,
          showUnload: false,
          enableUnload: false,
          showCollect: false,
          enableCollect: false,
          showCheckOut: false,
          enableCheckOut: false,
        );
      }
      final kg = double.tryParse(d.sumwg.trim()) ?? 0;
      final weightLabel = kg > 0
          ? '${d.sumwg.trim()} กก.'
          : (isBagOnly ? 'เปิดดูรายการถุง/น้ำหนัก' : 'เปิดดูรายการถัง/น้ำหนัก');
      return HospitalCollectionActionUi(
        phase: HospitalCardActionPhase.legFinished,
        showDepart: false,
        enableDepart: false,
        showMap: false,
        enableMap: false,
        showCheckIn: false,
        enableCheckIn: false,
        showUnload: false,
        enableUnload: false,
        showCollect: allowFinishedReview,
        enableCollect: allowFinishedReview,
        collectLabel: allowFinishedReview ? 'ดูรายการเก็บขน' : null,
        collectSubtitle: allowFinishedReview ? weightLabel : null,
        showCheckOut: false,
        enableCheckOut: false,
        showReprint: allowFinishedReprint || allowFinishedReview,
        enableReprint: allowFinishedReprint || allowFinishedReview,
      );
    case HospitalCardActionPhase.atHospital:
      final readyCheckout = isHospitalWorkReadyForCheckout(d);
      final cancelPending = d.cancelRequest?.isPending == true;
      final workEnabled = !cancelPending;
      // ยังอยู่ที่ รพ. — เปิด「เก็บขน」เสมอให้ทำต่อได้ (เช่น ลงชื่อ TES)
      // เช็คเอาท์โชว์เมื่อชั่ง/รูป/PIN พร้อมแล้ว แต่ไม่บังคับให้จบจากหน้านี้ทันที
      // เก็บถุง (tankcar=N) — ไม่แสดงนำถังลง · ปุ่มหลักเป็นชั่งถุง
      // รออนุมัติยกเลิก — บล็อกเก็บขน/เช็คเอาท์
      return HospitalCollectionActionUi(
        phase: phase,
        showDepart: false,
        enableDepart: false,
        showMap: false,
        enableMap: false,
        showCheckIn: false,
        enableCheckIn: false,
        showUnload: showUnloadForCard,
        enableUnload: showUnloadForCard && workEnabled,
        showCollect: true,
        enableCollect: workEnabled,
        collectLabel: isBagOnly ? 'ชั่งถุง' : 'เก็บขน',
        collectSubtitle: isBagOnly && workEnabled
            ? (hospitalPlannedBagCount(d) > 0
                  ? '${TransactionCollectionMode.bagUiLabel} · จำนวน ${hospitalPlannedBagCount(d)} ถุง'
                  : '${TransactionCollectionMode.bagUiLabel} · ไม่สแกนถัง')
            : null,
        showCheckOut: readyCheckout,
        enableCheckOut: readyCheckout && workEnabled,
        checkOutSubtitle: cancelPending
            ? 'รออนุมัติยกเลิก'
            : checkoutSubtitleFor(d),
        workBlockedHint: cancelPending
            ? 'รอฝ่ายปฏิบัติการโรงอนุมัติการยกเลิก'
            : null,
        showCancelRequest: !cancelPending,
        enableCancelRequest: !cancelPending,
        cancelPending: cancelPending,
      );
    case HospitalCardActionPhase.enRoute:
      return HospitalCollectionActionUi(
        phase: phase,
        showDepart: true,
        enableDepart: false,
        departLabel: tracking ? 'ส่งตำแหน่ง…' : 'กำลังเดินทาง',
        showMap: true,
        enableMap: true,
        showCheckIn: true,
        enableCheckIn:
            !checkingProximity && (bypassProximity || withinCheckInRadius),
        showUnload: showUnloadForCard,
        enableUnload: false,
        showCollect: true,
        enableCollect: false,
        collectLabel: isBagOnly ? 'ชั่งถุง' : 'เก็บขน',
        workBlockedHint: isBagOnly
            ? 'เช็คอินที่ รพ. ก่อนชั่งถุง'
            : 'เช็คอินที่ รพ. ก่อนนำถังลงหรือเก็บขน',
        showCheckOut: false,
        enableCheckOut: false,
      );
    case HospitalCardActionPhase.notStarted:
      final departBlockedByScan = !departureAllowed;
      final departBlockedByOther = otherActive && !departDone;
      String departLabel;
      String? departSubtitle;
      if (departBlockedByScan) {
        departLabel = 'สแกนไม่ครบ';
        departSubtitle = departureMissingSubtitle;
      } else if (departBlockedByOther) {
        departLabel = 'รอรายการก่อนหน้า';
        departSubtitle = 'เช็คเอาท์ รพ. ที่กำลังทำอยู่ก่อน';
      } else {
        departLabel = 'กำลังเดินทาง';
        departSubtitle = null;
      }
      return HospitalCollectionActionUi(
        phase: phase,
        showDepart: true,
        enableDepart: departureAllowed && !otherActive && !departDone,
        departLabel: departLabel,
        departSubtitle: departSubtitle,
        showMap: false,
        enableMap: false,
        showCheckIn: false,
        enableCheckIn: false,
        showUnload: showUnloadForCard,
        enableUnload: false,
        showCollect: true,
        enableCollect: false,
        collectLabel: isBagOnly ? 'ชั่งถุง' : 'เก็บขน',
        workBlockedHint: 'กด「กำลังเดินทาง」และเช็คอินที่ รพ. ก่อน',
        showCheckOut: false,
        enableCheckOut: false,
      );
  }
}
