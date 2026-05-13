
class FirstWeightHospitalModel{
  String hospitalname;
  String id;
  String onsitename;
  String onsiteid;
  String zoneid;
  FirstWeightHospitalModel({
    this.zoneid,
    this.hospitalname,
    this.id,
  });
  List toMyLIST(dynamic json,dynamic newData,String _dtgroup) {
    final List<FirstWeightHospitalModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(FirstWeightHospitalModel.fromJsonToList(newData,_dtgroup));}
    for (var item in json) {
      _data.add(FirstWeightHospitalModel.fromJsonToList(item,_dtgroup));
    }
    return _data;
  }
  FirstWeightHospitalModel.fromJsonToList(dynamic json,String _dtgroup) {
    id = json['id'].toString();
    hospitalname = json['hospital_name'].toString();
    zoneid = json['zone_id'].toString();
  }  
}