class FirstWeightHospitalModel {
  String hospitalname;
  String id;
  String onsitename;
  String onsiteid;
  String zoneid;
  FirstWeightHospitalModel({
    this.zoneid = '',
    this.hospitalname = '',
    this.id = '',
    this.onsitename = '',
    this.onsiteid = '',
  });

  List<FirstWeightHospitalModel> toMyLIST(
      dynamic json, dynamic newData, String dtgroup) {
    final List<FirstWeightHospitalModel> data = <FirstWeightHospitalModel>[];
    if (newData != null && newData != '') {
      data.add(FirstWeightHospitalModel.fromJsonToList(newData, dtgroup));
    }
    if (json is List) {
      for (final item in json) {
        data.add(FirstWeightHospitalModel.fromJsonToList(item, dtgroup));
      }
    }
    return data;
  }

  factory FirstWeightHospitalModel.fromJsonToList(
      dynamic json, String dtgroup) {
    return FirstWeightHospitalModel(
      id: json['id'].toString(),
      hospitalname: json['hospital_name'].toString(),
      zoneid: json['zone_id'].toString(),
      onsitename: json['onsite_name']?.toString() ?? '',
      onsiteid: json['onsite_id']?.toString() ?? '',
    );
  }
}
