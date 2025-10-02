
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

class PrintDataModel{

  FeildData getFeildData(widget){
    
    HospitalsModel trans = widget.parameters;
    ResultTransectionEMP emp = widget.resultTransectionEMP;

    print('emp.hos_sign_name: ' + emp.hossignname.toString());

    if(emp.worker1name==null){emp.worker1name='';} 
    if(emp.worker2name==null){emp.worker2name='';} 
    if(emp.worker3name==null){emp.worker3name='';} 
    if(emp.worker4name==null){emp.worker4name='';} 
    if(emp.worker5name==null){emp.worker5name='';} 


    FeildData feildData = new FeildData() ;
    feildData.bookno = trans.refno;
    feildData.docno =trans.orderno;
    feildData.carno = emp.carno;
    feildData.driver = emp.drivername;
    feildData.driverphone = emp.driverphone;
    feildData.worker1 = emp.worker1name;
    feildData.worker2 = emp.worker1name == '' ? emp.worker2name : ',   ' + emp.worker2name;
    feildData.worker3 = (emp.worker1name + emp.worker2name) == '' ? emp.worker3name : ',   ' + emp.worker3name;
    feildData.worker3 = emp.worker4name == '' ? feildData.worker3 : feildData.worker3 + ',  ';
    feildData.worker4 = emp.worker4name;
    feildData.worker5 = emp.worker4name == '' ? emp.worker5name : ',  ' + emp.worker5name;
    feildData.workerphone = '';
    feildData.docdate = trans.docdate;
    feildData.hospitalname = trans.hospitalname;
    feildData.timein = trans.timein;
    feildData.timeout = trans.timeout;
    feildData.hosweight = '';// Services().fnnum(totalWasteWeight,2);
    feildData.hospempname = emp.hossignname;
    feildData.hospempsign = emp.hossign;
    feildData.driver1 = emp.drivername;
    feildData.driversign = emp.tessign;
    feildData.factoryname = trans.factoryname;
    feildData.facaddress = trans.facaddress;
    feildData.facweight = '';// Services().fnnum(totalWasteWeight,2);
    feildData.facempname = emp.facsignname;
    feildData.facempsign = emp.facsign;
    feildData.facdate = '';
    return feildData;
  }
}

  
  class FeildData {
    String bookno;
    String docno;
    String carno;
    String driver;
    String driverphone;
    String worker1;
    String worker2;
    String worker3;
    String worker4;
    String worker5;
    String workerphone;
    String docdate;
    String hospitalname;
    String timein;
    String timeout;
    String hosweight;
    String hospempname;
    String hospempsign;
    String driver1;
    String driversign;
    String factoryname;
    String facaddress;
    String facweight;
    String facempname;
    String facempsign;
    String facdate;
    FeildData({
      this.bookno,
      this.docno,
      this.carno,
      this.driver,
      this.driverphone,
      this.worker1,
      this.worker2,
      this.worker3,
      this.worker4,
      this.worker5,
      this.workerphone,
      this.docdate,
      this.hospitalname,
      this.timein,
      this.timeout,
      this.hosweight,
      this.hospempname,
      this.hospempsign,
      this.driver1,
      this.driversign,
      this.factoryname,
      this.facaddress,
      this.facweight,
      this.facempname,
      this.facempsign,
      this.facdate,
    });
  }
