class TransectionModel {
  String? ordId;
  String? ordDate;
  String? refDoc;
  String? hospitalId;
  String? contactId;
  String? carNo;
  String? user0;
  String? user1;
  String? user2;
  String? user3;
  String? user4;
  String? user5;
  String? user6;
  String? timeIn;
  String? timeOut;
  String? userIn;
  String? userOut;
  String? note;
  String? inactive;
  String? confirmBy;
  String? confirmDate;
  String? signature;
  String? facId;
  String? listTank;
  String? facSignDate;
  String? editData;
  String? wasteId;
  String? statusDel;
  String? delDate;
  String? uname0;
  String? uname1;
  String? uname2;
  String? uname3;
  String? uname4;
  String? uname5;
  String? uname6;
  String? hospitalName;
  String? facName;
  String? contactName;
  String? status;
  String? curStatus;
  String? wasteName;
  String? tesSign;

  TransectionModel(
      {this.ordId,
      this.ordDate,
      this.refDoc,
      this.hospitalId,
      this.contactId,
      this.carNo,
      this.user0,
      this.user1,
      this.user2,
      this.user3,
      this.user4,
      this.user5,
      this.user6,
      this.timeIn,
      this.timeOut,
      this.userIn,
      this.userOut,
      this.note,
      this.inactive,
      this.confirmBy,
      this.confirmDate,
      this.signature,
      this.facId,
      this.listTank,
      this.facSignDate,
      this.editData,
      this.wasteId,
      this.statusDel,
      this.delDate,
      this.uname0,
      this.uname1,
      this.uname2,
      this.uname3,
      this.uname4,
      this.uname5,
      this.uname6,
      this.hospitalName,
      this.facName,
      this.contactName,
      this.status,
      this.curStatus,
      this.wasteName,
      this.tesSign});

  TransectionModel.fromJson(Map<String, dynamic> json) {
    ordId = json['ord_id'];
    ordDate = json['ord_date'];
    refDoc = json['ref_doc'];
    hospitalId = json['hospital_id'];
    contactId = json['contact_id'];
    carNo = json['car_no'];
    user0 = json['user0'];
    user1 = json['user1'];
    user2 = json['user2'];
    user3 = json['user3'];
    user4 = json['user4'];
    user5 = json['user5'];
    user6 = json['user6'];
    timeIn = json['time_in'];
    timeOut = json['time_out'];
    userIn = json['user_in'];
    userOut = json['user_out'];
    note = json['note'];
    inactive = json['inactive'];
    confirmBy = json['confirm_by'];
    confirmDate = json['confirm_date'];
    signature = json['signature'];
    facId = json['fac_id'];
    listTank = json['list_tank'];
    facSignDate = json['fac_sign_date'];
    editData = json['edit_data'];
    wasteId = json['waste_id'];
    statusDel = json['status_del'];
    delDate = json['del_date'];
    uname0 = json['uname0'];
    uname1 = json['uname1'];
    uname2 = json['uname2'];
    uname3 = json['uname3'];
    uname4 = json['uname4'];
    uname5 = json['uname5'];
    uname6 = json['uname6'];
    hospitalName = json['hospital_name'];
    facName = json['fac_name'];
    contactName = json['contact_name'];
    status = json['status'];
    curStatus = json['cur_status'];
    wasteName = json['waste_name'];
    tesSign = json['tes_sign'];
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = new Map<String, dynamic>();
    data['ord_id'] = this.ordId;
    data['ord_date'] = this.ordDate;
    data['ref_doc'] = this.refDoc;
    data['hospital_id'] = this.hospitalId;
    data['contact_id'] = this.contactId;
    data['car_no'] = this.carNo;
    data['user0'] = this.user0;
    data['user1'] = this.user1;
    data['user2'] = this.user2;
    data['user3'] = this.user3;
    data['user4'] = this.user4;
    data['user5'] = this.user5;
    data['user6'] = this.user6;
    data['time_in'] = this.timeIn;
    data['time_out'] = this.timeOut;
    data['user_in'] = this.userIn;
    data['user_out'] = this.userOut;
    data['note'] = this.note;
    data['inactive'] = this.inactive;
    data['confirm_by'] = this.confirmBy;
    data['confirm_date'] = this.confirmDate;
    data['signature'] = this.signature;
    data['fac_id'] = this.facId;
    data['list_tank'] = this.listTank;
    data['fac_sign_date'] = this.facSignDate;
    data['edit_data'] = this.editData;
    data['waste_id'] = this.wasteId;
    data['status_del'] = this.statusDel;
    data['del_date'] = this.delDate;
    data['uname0'] = this.uname0;
    data['uname1'] = this.uname1;
    data['uname2'] = this.uname2;
    data['uname3'] = this.uname3;
    data['uname4'] = this.uname4;
    data['uname5'] = this.uname5;
    data['uname6'] = this.uname6;
    data['hospital_name'] = this.hospitalName;
    data['fac_name'] = this.facName;
    data['contact_name'] = this.contactName;
    data['status'] = this.status;
    data['cur_status'] = this.curStatus;
    data['waste_name'] = this.wasteName;
    data['tes_sign'] = this.tesSign;
    return data;
  }
}