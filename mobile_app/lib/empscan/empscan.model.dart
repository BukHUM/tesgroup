
class EmpScanModel {
  String rowid;
  String tnid;
  String updateby;
  String scandate;
  String sort;
  String qrid;
  String dtgroup;
  String prename;
  String localname;
  EmpScanModel({
    this.rowid = '',
    this.tnid = '',
    this.updateby = '',
    this.scandate = '',
    this.sort = '',
    this.qrid = '',
    this.dtgroup = '',
    this.prename = '',
    this.localname = '',
  });

  List<EmpScanModel> toMyLIST(dynamic json, dynamic newData) {
    final List<EmpScanModel> data = <EmpScanModel>[];
    if (newData != null && newData != '') {
      data.add(EmpScanModel.fromJsonToList(newData));
    }
    if (json is List) {
      for (final item in json) {
        data.add(EmpScanModel.fromJsonToList(item));
      }
    }
    return data;
  }

  factory EmpScanModel.fromJsonToList(dynamic json) {
    return EmpScanModel(
      rowid: json['row_id'].toString(),
      tnid: json['tn_id'].toString(),
      updateby: json['update_by'].toString(),
      scandate: json['scan_date'].toString(),
      sort: json['sort'].toString(),
      qrid: json['qr_id'].toString(),
      dtgroup: json['dt_group'].toString(),
      prename: json['pre_name'].toString(),
      localname: json['local_name'].toString(),
    );
  }
}

class ResultTransectionEMP {
  List<EmpScanModel> datas;
  String countCAR;
  String countDRIVER;
  String countWORKER;
  int countsign;
  int counttank;
  double sumwg;

  String carno;
  String drivername;
  String worker1name;
  String worker2name;
  String worker3name;
  String worker4name;
  String worker5name;
  String driverphone;

  String tessign;
  String hossign;
  String facsign;

  String tessignname;
  String hossignname;
  String facsignname;

  bool customerConfirmed;
  bool portalDeferred;
  bool canDeferPortal;
  bool photosComplete;
  int photoCount;
  int photosMax;
  bool equipmentOnTruck;
  bool personnelReady;
  String personnelSource;
  String customerSignMode;

  ResultTransectionEMP({
    List<EmpScanModel>? datas,
    this.countCAR = '0',
    this.countDRIVER = '0',
    this.countWORKER = '0',
    this.countsign = 0,
    this.counttank = 0,
    this.sumwg = 0,
    this.carno = '',
    this.drivername = '',
    this.worker1name = '',
    this.worker2name = '',
    this.worker3name = '',
    this.worker4name = '',
    this.worker5name = '',
    this.driverphone = '',
    this.tessign = '',
    this.hossign = '',
    this.facsign = '',
    this.tessignname = '',
    this.hossignname = '',
    this.facsignname = '',
    this.customerConfirmed = false,
    this.portalDeferred = false,
    this.canDeferPortal = false,
    this.photosComplete = false,
    this.photoCount = 0,
    this.photosMax = 5,
    this.equipmentOnTruck = false,
    this.personnelReady = false,
    this.personnelSource = '',
    this.customerSignMode = '',
  }) : datas = datas ?? <EmpScanModel>[];
}
