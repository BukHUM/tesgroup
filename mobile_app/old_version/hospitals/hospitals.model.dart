import 'package:flutterapp/hospitals/hospitals.controller.dart';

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
    String zoneid;
    String tankhos;


    HospitalsModel({
      this.id,
      this.docdate,
      this.refno,
      this.hospitalid,
      this.hospitalname,
      this.hosptlat,
      this.hostlong,
      this.factoryid,
      this.factoryname,
      this.faclat,
      this.faclong,
      this.wastetypeid,
      this.wastename,
      this.tankids,
      this.note,
      this.orderno,
      this.dtgroup,
      this.sumwg,
      this.facaddress,
      this.timein,
      this.timeout,
      this.carid,
      this.carno,      
      this.tankcar, 
      this.qty, 
      this.zoneid, 
      this.tankhos,
    });

    // dt_group(){
    //   return 'hos';
    // }
    groupid(){
      String id = '';
      if(dtgroup=='hos'){id=this.hospitalid;}
      if(dtgroup=='fac'){id=this.factoryid;}
      return id;
    }


  List toMyLIST(dynamic json,dynamic newData,String _dtgroup) {
    final List<HospitalsModel> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(HospitalsModel.fromJsonToList(newData,_dtgroup));}
    for (var item in json) {
      _data.add(HospitalsModel.fromJsonToList(item,_dtgroup));
    }
    return _data;
  }
  HospitalsModel.fromJsonToList(dynamic json,String _dtgroup) {
    id = json['id'].toString();
    docdate = json['doc_date'].toString();
    refno = json['ref_no'].toString();
    hospitalid = json['hospital_id'].toString();
    hospitalname = json['hospital_name'].toString();
    hosptlat = json['hospt_lat'].toString();
    hostlong = json['host_long'].toString();
    factoryid = json['factory_id'].toString();
    factoryname = json['factory_name'].toString();
    faclat = json['fac_lat'].toString();
    faclong = json['fac_long'].toString();
    wastetypeid = json['waste_type_id'].toString();
    wastename = json['waste_name'].toString();
    tankids = json['tank_ids'].toString();
    note = json['note'].toString();
    orderno = HospitalService().formatOrderNo(id);
    sumwg = json['sum_wg'].toString();
    facaddress = json['fac_address'].toString();
    timein = json['time_in'].toString();
    timeout = json['time_out'].toString();
    carid = json['car_id'].toString();
    carno = json['car_no'].toString();
    tankcar = json['tankcar'].toString();
    qty = json['qty'].toString();
    zoneid = json['zone_id'].toString();
    tankhos = json['tankhos'].toString();
    dtgroup = _dtgroup;
  }
    Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = new Map<String, dynamic>();
      data['id']=this.id;
      data['doc_date']=this.docdate;
      data['ref_no']=this.refno;
      data['hospital_id']=this.hospitalid;
      data['hospital_name']=this.hospitalname;
      data['hospt_lat']=this.hosptlat;
      data['host_long']=this.hostlong;
      data['factory_id']=this.factoryid;
      data['factory_name']=this.factoryname;
      data['fac_lat']=this.faclat;
      data['fac_long']=this.faclong;
      data['waste_type_id']=this.wastetypeid;
      data['waste_name']=this.wastename;
      data['tank_ids']=this.tankids;
      data['note']=this.note;
      data['dt_group']=this.dtgroup;
      data['sum_wg']=this.sumwg;
      data['fac_address']=this.facaddress;
      data['time_in']=this.timein;
      data['time_out']=this.timeout;
      data['car_id']=this.carid;
      data['car_no']=this.carno;
      data['tankcar']=this.tankcar;
      data['qty']=this.qty;
      data['zone_id']=this.zoneid;
      data['tankhos']=this.tankhos;
    return data;
  }



}
