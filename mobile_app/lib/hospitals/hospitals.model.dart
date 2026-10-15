import 'package:flutterapp/collection/collection_cancel_request.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/utils/transaction_ref_no.dart';

class HospitalsModel {
  String id;
  String docdate;
  String refno;
  String hospitalid;
  String hospitalname;
  String hosptlat;
  String hostlong;
  String factoryid;
  String factoryname;
  String faclat;
  String faclong;
  String wastetypeid;
  String wastename;
  String tankids;
  String note;
  String orderno;
  String dtgroup;
  String sumwg;
  String facaddress;
  String timein;
  String timeout;
  String carid;
  String carno;
  String tankcar;
  String qty;

  /// เป้าหมายถังจาก transaction.qty เท่านั้น (0 = ไม่ได้กำหนด)
  String transactionQty;
  String zoneid;
  String tankhos;

  /// pending | departing | in_progress | en_route_factory | completed
  String status;

  /// scheduled = ตามเวลานัดวันนี้, today = รายการ doc_date วันนี้
  String listGroup;
  String scheduleTimeLabel;
  String checkedInAt;

  /// เวลาเริ่มเดินทางจาก API (`departure_started_at`)
  String departureStartedAt;
  String driverId;

  /// ตรงสถิติ「ต้องเข้าตามกำหนด」จาก API (งานค้าง + มีตารางเก็บวันนี้)
  bool scheduledDueStat;

  /// งานค้าง doc_date ก่อนวันนี้ (ตรง pending_backlog)
  bool pendingBacklogStat;
  bool checkoutReady;
  String checkoutHint;

  /// ชั่งทั้งคัน (gross → นำถังลง → tare) เสร็จแล้ว — ปิดปุ่มชั่งทั้งคัน/นำถังลง
  bool factoryWeighingComplete;
  CollectionCancelRequestInfo? cancelRequest;
  int tripNo;
  bool tripLocked;
  String tripLockHint;

  HospitalsModel({
    this.id = '',
    this.docdate = '',
    this.refno = '',
    this.hospitalid = '',
    this.hospitalname = '',
    this.hosptlat = '',
    this.hostlong = '',
    this.factoryid = '',
    this.factoryname = '',
    this.faclat = '',
    this.faclong = '',
    this.wastetypeid = '',
    this.wastename = '',
    this.tankids = '',
    this.note = '',
    this.orderno = '',
    this.dtgroup = '',
    this.sumwg = '',
    this.facaddress = '',
    this.timein = '',
    this.timeout = '',
    this.carid = '',
    this.carno = '',
    this.tankcar = '',
    this.qty = '',
    this.transactionQty = '',
    this.zoneid = '',
    this.tankhos = '',
    this.status = 'pending',
    this.listGroup = 'today',
    this.scheduleTimeLabel = '',
    this.checkedInAt = '',
    this.departureStartedAt = '',
    this.driverId = '',
    this.scheduledDueStat = false,
    this.pendingBacklogStat = false,
    this.checkoutReady = false,
    this.checkoutHint = '',
    this.factoryWeighingComplete = false,
    this.cancelRequest,
    this.tripNo = 1,
    this.tripLocked = false,
    this.tripLockHint = '',
  });

  String get tripLockMessage {
    final hint = tripLockHint.trim();
    return hint.isNotEmpty ? hint : 'รอเที่ยวก่อน';
  }

  /// ประเภทขยะจากรายการเก็บขน (`tb_waste_type.waste_name`)
  String get wasteTypeDisplayLabel {
    final name = wastename.trim();
    if (name.isEmpty || name.toLowerCase() == 'null') {
      return '';
    }
    return name;
  }

  bool isAssignedToUser(int userId) {
    if (userId <= 0) {
      return false;
    }
    return (int.tryParse(driverId) ?? 0) == userId;
  }

  // dt_group(){
  //   return 'hos';
  // }
  groupid() {
    String id = '';
    if (dtgroup == 'hos') {
      id = hospitalid;
    }
    if (dtgroup == 'fac') {
      id = factoryid;
    }
    return id;
  }

  List<HospitalsModel> toMyLIST(dynamic json, dynamic newData, String dtgroup) {
    final List<HospitalsModel> data = <HospitalsModel>[];
    if (newData != null && newData != '') {
      data.add(HospitalsModel.fromJsonToList(newData, dtgroup));
    }
    if (json is List) {
      for (var item in json) {
        data.add(HospitalsModel.fromJsonToList(item, dtgroup));
      }
    }
    return data;
  }

  factory HospitalsModel.fromJsonToList(dynamic json, String dtgroup) {
    final idStr = json['id'].toString();
    return HospitalsModel(
      id: idStr,
      docdate: json['doc_date'].toString(),
      refno: json['ref_no'].toString(),
      hospitalid: json['hospital_id'].toString(),
      hospitalname: json['hospital_name'].toString(),
      hosptlat: json['hospt_lat'].toString(),
      hostlong: json['host_long'].toString(),
      factoryid: json['factory_id'].toString(),
      factoryname: json['factory_name'].toString(),
      faclat: json['fac_lat'].toString(),
      faclong: json['fac_long'].toString(),
      wastetypeid: json['waste_type_id']?.toString() ?? '',
      wastename: json['waste_name']?.toString() ?? '',
      tankids: json['tank_ids'].toString(),
      note: json['note'].toString(),
      orderno: TransactionRefNo.display(json['ref_no']?.toString(), idStr),
      sumwg: json['sum_wg'].toString(),
      facaddress: json['fac_address'].toString(),
      timein: json['time_in'].toString(),
      timeout: json['time_out'].toString(),
      carid: json['car_id'].toString(),
      carno: json['car_no'].toString(),
      tankcar: TransactionCollectionMode.normalize(json['tankcar']?.toString()),
      qty: json['qty'].toString(),
      transactionQty: json['transaction_qty']?.toString() ?? '',
      zoneid: json['zone_id'].toString(),
      tankhos: json['tankhos'].toString(),
      dtgroup: dtgroup,
      status: json['status']?.toString() ?? 'pending',
      listGroup: json['list_group']?.toString() ?? '',
      scheduleTimeLabel: json['schedule_time_label']?.toString() ?? '',
      checkedInAt: json['checked_in_at']?.toString() ?? '',
      departureStartedAt: json['departure_started_at']?.toString() ?? '',
      driverId: json['driver_id']?.toString() ?? '',
      scheduledDueStat: _parseBool(json['scheduled_due']),
      pendingBacklogStat: _parseBool(json['pending_backlog']),
      checkoutReady: _parseBool(json['checkout_ready']),
      checkoutHint: json['checkout_hint']?.toString() ?? '',
      factoryWeighingComplete: _parseBool(json['factory_weighing_complete']),
      cancelRequest: CollectionCancelRequestInfo.tryParse(
        json['cancel_request'],
      ),
      tripNo: _parseTripNo(json['trip_no']),
      tripLocked: _parseBool(json['trip_locked']),
      tripLockHint: json['trip_lock_hint']?.toString() ?? '',
    );
  }

  bool get isScheduledGroup => listGroup == 'scheduled';

  bool get hasCheckedIn {
    final c = checkedInAt.trim();
    if (c.isNotEmpty && c != 'null') {
      return true;
    }
    return status == 'in_progress' || status == 'completed';
  }

  bool get hasDeparted {
    final d = departureStartedAt.trim();
    if (d.isNotEmpty && d != 'null') {
      return true;
    }
    if (hasCheckedIn) {
      return true;
    }
    return status == 'departing' ||
        status == 'in_progress' ||
        status == 'en_route_factory' ||
        status == 'near_arrival';
  }

  bool get isCompleted => status == 'completed';

  /// เช็คเอาท์จาก รพ. แล้ว (กำลังไปศูนย์กำจัด)
  bool get hasHospitalCheckedOut =>
      status.trim().toLowerCase() == 'en_route_factory';

  /// เสร็จฝั่งคนขับ — รวมชั่งทั้งคันแล้ว (รออนุมัติโรง)
  bool get isDriverStatsCompleted => isCompleted || factoryWeighingComplete;

  /// กำลังดำเนินการ — ตั้งแต่กดออกเดินทางจนถึงก่อนชั่งทั้งคัน/เสร็จสิ้น
  bool get isOperationallyInProgress => !isDriverStatsCompleted && hasDeparted;
  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['id'] = id;
    data['doc_date'] = docdate;
    data['ref_no'] = refno;
    data['hospital_id'] = hospitalid;
    data['hospital_name'] = hospitalname;
    data['hospt_lat'] = hosptlat;
    data['host_long'] = hostlong;
    data['factory_id'] = factoryid;
    data['factory_name'] = factoryname;
    data['fac_lat'] = faclat;
    data['fac_long'] = faclong;
    data['waste_type_id'] = wastetypeid;
    data['waste_name'] = wastename;
    data['tank_ids'] = tankids;
    data['note'] = note;
    data['orderno'] = orderno;
    data['dt_group'] = dtgroup;
    data['sum_wg'] = sumwg;
    data['fac_address'] = facaddress;
    data['time_in'] = timein;
    data['time_out'] = timeout;
    data['car_id'] = carid;
    data['car_no'] = carno;
    data['tankcar'] = tankcar;
    data['qty'] = qty;
    data['transaction_qty'] = transactionQty;
    data['zone_id'] = zoneid;
    data['tankhos'] = tankhos;
    data['status'] = status;
    data['list_group'] = listGroup;
    data['schedule_time_label'] = scheduleTimeLabel;
    data['checked_in_at'] = checkedInAt;
    data['departure_started_at'] = departureStartedAt;
    data['driver_id'] = driverId;
    data['scheduled_due'] = scheduledDueStat;
    data['pending_backlog'] = pendingBacklogStat;
    data['checkout_ready'] = checkoutReady;
    data['checkout_hint'] = checkoutHint;
    data['factory_weighing_complete'] = factoryWeighingComplete;
    if (cancelRequest != null) {
      data['cancel_request'] = cancelRequest!.toJson();
    }
    data['trip_no'] = tripNo;
    data['trip_locked'] = tripLocked;
    data['trip_lock_hint'] = tripLockHint;
    return data;
  }

  static int _parseTripNo(dynamic value) {
    final n = int.tryParse(value?.toString() ?? '') ?? 1;
    if (n < 1) return 1;
    if (n > 5) return 1;
    return n;
  }

  static bool _parseBool(dynamic value) {
    if (value == true) return true;
    if (value == false) return false;
    final s = value?.toString().trim().toLowerCase() ?? '';
    return s == '1' || s == 'true' || s == 'yes';
  }

  factory HospitalsModel.fromCacheMap(Map<String, dynamic> json) {
    final idStr = json['id']?.toString() ?? '';
    var order = json['orderno']?.toString() ?? '';
    if (order.isEmpty && idStr.isNotEmpty) {
      order = TransactionRefNo.display(json['ref_no']?.toString(), idStr);
    }
    return HospitalsModel(
      id: idStr,
      docdate: json['doc_date']?.toString() ?? '',
      refno: json['ref_no']?.toString() ?? '',
      hospitalid: json['hospital_id']?.toString() ?? '',
      hospitalname: json['hospital_name']?.toString() ?? '',
      hosptlat: json['hospt_lat']?.toString() ?? '',
      hostlong: json['host_long']?.toString() ?? '',
      factoryid: json['factory_id']?.toString() ?? '',
      factoryname: json['factory_name']?.toString() ?? '',
      faclat: json['fac_lat']?.toString() ?? '',
      faclong: json['fac_long']?.toString() ?? '',
      wastetypeid: json['waste_type_id']?.toString() ?? '',
      wastename: json['waste_name']?.toString() ?? '',
      tankids: json['tank_ids']?.toString() ?? '',
      note: json['note']?.toString() ?? '',
      orderno: order,
      dtgroup: json['dt_group']?.toString() ?? 'hos',
      sumwg: json['sum_wg']?.toString() ?? '',
      facaddress: json['fac_address']?.toString() ?? '',
      timein: json['time_in']?.toString() ?? '',
      timeout: json['time_out']?.toString() ?? '',
      carid: json['car_id']?.toString() ?? '',
      carno: json['car_no']?.toString() ?? '',
      tankcar: TransactionCollectionMode.normalize(json['tankcar']?.toString()),
      qty: json['qty']?.toString() ?? '',
      transactionQty: json['transaction_qty']?.toString() ?? '',
      zoneid: json['zone_id']?.toString() ?? '',
      tankhos: json['tankhos']?.toString() ?? '',
      status: json['status']?.toString() ?? 'pending',
      listGroup: json['list_group']?.toString() ?? '',
      scheduleTimeLabel: json['schedule_time_label']?.toString() ?? '',
      checkedInAt: json['checked_in_at']?.toString() ?? '',
      departureStartedAt: json['departure_started_at']?.toString() ?? '',
      driverId: json['driver_id']?.toString() ?? '',
      scheduledDueStat: _parseBool(json['scheduled_due']),
      pendingBacklogStat: _parseBool(json['pending_backlog']),
      checkoutReady: _parseBool(json['checkout_ready']),
      checkoutHint: json['checkout_hint']?.toString() ?? '',
      factoryWeighingComplete: _parseBool(json['factory_weighing_complete']),
      cancelRequest: CollectionCancelRequestInfo.tryParse(
        json['cancel_request'],
      ),
      tripNo: _parseTripNo(json['trip_no']),
      tripLocked: _parseBool(json['trip_locked']),
      tripLockHint: json['trip_lock_hint']?.toString() ?? '',
    );
  }

  static List<HospitalsModel> listFromCachePayload(List<dynamic> raw) {
    final out = <HospitalsModel>[];
    for (final item in raw) {
      if (item is Map) {
        out.add(HospitalsModel.fromCacheMap(Map<String, dynamic>.from(item)));
      }
    }
    return out;
  }
}
