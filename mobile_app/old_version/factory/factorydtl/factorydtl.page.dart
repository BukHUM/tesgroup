import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/utils/services.dart';

class FactoryDTLPage extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  FactoryDTLPage({Key key, @required this.parameters,this.resultTransectionEMP}) : super(key: key);


  @override
  _FactoryDTLPageState createState() => _FactoryDTLPageState();
}

class _FactoryDTLPageState extends State<FactoryDTLPage> {
  List<HospTransectionModel> datas = List();
  ScrollController scrollController = new ScrollController();
  ResultTransectionEMP resultTransectionEMP;
  double totalTankWeight = 0;
  double totalWasteWeight = 0;





  
  @override
  void initState() {
    resultTransectionEMP = widget.resultTransectionEMP;
    // resultTransectionEMP.datas = List();
    // resultTransectionEMP.countCAR = '0';
    // resultTransectionEMP.countDRIVER = '0';
    // resultTransectionEMP.countWORKER = '0';
    // resultTransectionEMP.countsign = 0;
    // resultTransectionEMP.counttank = 0;
    // resultTransectionEMP.sumwg = 0;

    new Future.delayed(const Duration(milliseconds: 10), getData);
    //new HospitalService().test();
    super.initState();
  }








  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Container(height: 30, child: Text('รายการกำจัดมูลฝอย')),
          centerTitle: true,
          actions: [
            Container(
              padding: EdgeInsets.fromLTRB(0.0, 0.0, 10.0, 0.0),
              child: Row(
                children: <Widget>[
                  Container(
                    height: 60,
                    child: IconButton(
                      icon: Icon(
                        Icons.refresh,
                        size: 40.0,
                      ),
                      onPressed: () {subgetData();},
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        body: ListView(shrinkWrap: true,
          controller: scrollController,
          //reverse: true,
          children: <Widget>[
            //SizedBox(height: heightBottom,),
            SizedBox(height: 20,),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                //Text('รายการบันทึกน้ำหนักมูลฝอย'),
                Text(widget.parameters.hospitalname,style: TextStyle(color: Colors.orange,fontSize: 16.0),),
                SizedBox(height: 3.0,),
                //Text('รายการบันทึกน้ำหนักมูลฝอย',style: TextStyle(color: Colors.black45,fontSize: 12.0),),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักขยะทั้งหมด   ',style: TextStyle(color: Colors.black45),),
                    // Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 18.0),),
                    Text(Services().fnnum(totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 18.0),),
                    Text(' กก.',style: TextStyle(color: Colors.black45),),
                  ],
                ),
                SizedBox(height: 5,),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักถัง   ',style: TextStyle(color: Colors.black45,fontSize: 9,),),
                    Text(Services().fnnum(totalTankWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 9),),
                    Text(' กก.',style: TextStyle(color: Colors.black45,fontSize: 9),),
                    SizedBox(width: 5,),
                    Text('น้ำหนักขยะ+ถัง   ',style: TextStyle(color: Colors.black45,fontSize: 9,),),
                    Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 9),),
                    Text(' กก.',style: TextStyle(color: Colors.black45,fontSize: 9),),
                    // SizedBox(width: 5,),
                    // Text('น้ำหนักขยะ   ',style: TextStyle(color: Colors.black45,fontSize: 9,),),
                    // Text(Services().fnnum(totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 9),),
                    // Text(' กก.',style: TextStyle(color: Colors.black45,fontSize: 9),),

                    // Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: TextStyle(color: Colors.lightBlue,fontSize: 18.0),),
                  ],
                ),                
                SizedBox(height: 3,),
                dataTableWeight(),
                //showBody(),
              ],
            ),
            SizedBox(height: 150,),
          ],
        ),
        // floatingActionButton: btnSelectButton(), //<<<<<<<< ปุ่มพิมพ์เอกสาร แต่เหมือนว่าให้ทางโรงเผาไปพิมพ์เอง ไม่ได้ให้แอพสั่งพิมพ์เลยปิดไว้ก่อน
        bottomNavigationBar: BottomAppBar(color: Colors.green.shade100, child: showBtnBottomNavigationBar() ),         
      ),
    );
  }

//-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------









  TextStyle textStyle1() {
    return TextStyle(fontSize: 12);
  }
  TextStyle textStyle2() {
    return TextStyle(
        color: Colors.white, fontWeight: FontWeight.bold, fontSize: 18.0);
  }
  TextStyle textStyle3() {
    return TextStyle(
        color: Colors.white, fontWeight: FontWeight.bold, fontSize: 14.0);
  }
  TextStyle textStyle4() {
    return TextStyle(
        color: Colors.orange.shade300, 
        fontWeight: FontWeight.bold, 
        fontSize: 14.0);
  }
  TextStyle textStyle5() {
    return TextStyle(
        color: Colors.orange.shade300, 
        //fontWeight: FontWeight.bold, 
        fontSize: 13.0);
  }



  getData(){
    String transectionid = widget.parameters.id.toString();
    // print(transectionid);
    EmpSacnController().getData(transectionid, context).then((res) {
      // print(res.tessignname);
      setState(() {
        resultTransectionEMP = res;
      });
      new Future.delayed(const Duration(milliseconds: 100), subgetData);
    }).catchError((err) {
      print('error4!!! getData(): ' + err.toString());
    });
  }

  int tankcarError = 0;
  subgetData(){
    HospTransctionCtrl().getData(context, widget.parameters)
    .then((res){
      // print('--------------------------------------------');
      // print(res);
      if(res==null){
        Navigator.of(context).pop();
      }
      totalTankWeight = 0;
      totalWasteWeight = 0;
      tankcarError = 0;
      setState(() {
        datas = res['data'];
        for(int i=0;i<datas.length;i++){
          tankcarError += int.parse(datas[i].tankcar);
          totalTankWeight += double.parse(datas[i].tankweight);
          totalWasteWeight += double.parse(datas[i].wasteweight);
        }
      });
    })
    .catchError((onError){
      print('Error!!! getData():  '+onError.toString());
    });    
  }


  Widget dataTableWeight() {
    if (datas.length <= 0) {
      return SizedBox();
    }
    double fontSize = 13;
    double fontSizeData = 11;

    return DataTable(
      headingRowHeight: 40,
      dataRowHeight: 30,
      columnSpacing: 10.0,
      columns: [
        DataColumn(
            label: Text(
              'ถังขึ้นรถ  #',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'คิวอาร์โค้ด',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ขยะ',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              // 'นน.ถัง+ขยะ    ถังขึ้นรถ',
              style: TextStyle(fontSize: fontSize,color: Colors.green),
            ),
            numeric: false,
            tooltip: ''),
        // DataColumn(label: Text(''), numeric: false, tooltip: ''),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                    Row(
                      children: <Widget>[
                        iconChangeTankToCAR(data),
                        SizedBox(width: 14,child: Text( data.seq,style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.right,),),
                      ],
                    ), onTap: () {
                  print('Selected ${data.seq}');
                }),
                DataCell(
                    Text(
                      data.qrcode,
                      style:
                          TextStyle(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.qrcode}');
                }),
                DataCell(
                    Text(
                      data.tankweight,
                      style:
                          TextStyle(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.tankweight}');
                }),
                DataCell(
                    Text(
                      data.wasteweight,
                      style:
                          TextStyle(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  print('Selected ${data.wasteweight}');
                }),
                DataCell(
                  txtTankwasteweight(data,fontSizeData),
                  // Text(data.tankwasteweight,style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.left,),
                onTap: () {
                  print('Selected ${data.tankwasteweight}');
                }),
              ],
            ),
          )
          .toList(),
    );
  }



  Widget txtTankwasteweight(HospTransectionModel data,fontSizeData){
    if(int.parse(data.tankcar)>0){
      return new Text(data.tankwasteweight+' *',style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.left,);
    } else {
      return new Text(data.tankwasteweight,style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.left,);
    }
  }


  Widget iconChangeTankToCAR(HospTransectionModel data){
          return
          Container(
            width: 49,
            alignment: Alignment.center,
            child: IconButton(
              alignment: Alignment.center,
              padding: EdgeInsets.all(0.0),
              icon: Icon(Icons.local_shipping,color: Colors.blue,size: 25,),
              onPressed: () { },
            ),
          );
  }


  Widget btnSignFactory() {
    return RaisedButton(
      textColor: Colors.white,
      onPressed: () {
        if(tankcarError>0){
          Services().alertOK(context, 'ถังศูนย์กำจัด!!!', 'จำนวนถังลงศูนย์ไม่ครบ ('+tankcarError.toString()+' ถัง)!!!');
          return null;
        }
        // if(datas.length==0){
        //   Services().flushBarAlert(context, 'ผิดพลาด!!!', 'ไม่พบน้ำหนักมูลฝอยในรายการ!!!', 10, true);
        //   return null;
        // }
        // if(datas.length != int.parse(widget.parameters.tankhos)){
        //   Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ครบ ('+datas.length.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
        //   return null;
        // } else {
        //   int tankCar = 0;
        //   for (var i = 0; i < datas.length; i++) {
        //     if(datas[i].moveto=='car'){tankCar++;}
        //   }
        //   if(tankCar != int.parse(widget.parameters.tankhos)){
        //     Services().alertOK(context, 'จำนวนถังขึ้นรถ!!!', 'จำนวนถังขึ้นรถไม่ครบ ('+tankCar.toString()+'/'+widget.parameters.tankhos+' ถัง)!!!');
        //     return null;
        //   }
        // }

        MaterialPageRoute materialPageRoute =
            MaterialPageRoute(builder: (BuildContext context) => SignaturePage(parameters: widget.parameters,signatueType:'fac',resultTransectionEMP: widget.resultTransectionEMP));
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              if(value!='OK'){
                // resultTransectionEMP = value.resultTransectionEMP;
                // print('resultTransectionEMP.facsign----------------------');
                // print(resultTransectionEMP.facsign);
                Navigator.pop(context, 'OK');
              }
            });
        //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton        
      },
      //textColor: Colors.white,
      padding: const EdgeInsets.all(0.0),
      child: Container(
        height: 50.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFF57F17),
              Color(0xFFFDD835),
            ],
          ),
        ),
        //padding: const EdgeInsets.only(top: 18.0, bottom: 18.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            new Text('ลายเซ็นต์\nจนท.โรงงานกำจัดมูลฝอย',textAlign: TextAlign.center,style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            //new Text('นำขึ้นรถ TES. (${qty}ถัง)',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
          ],
        ),
      ),
    );
  }

  Widget showBtnBottomNavigationBar(){
    return Row(children: <Widget>[
      SizedBox(width: 2.0,),
      Expanded(child: 
        btnSignFactory(),
      ),
      SizedBox(width: 2.0,),
    ],
    );      
  }
  









  Future<bool> _onWillPop() async {
    // widget.parameters.sum_wg = Services().fnnum(resultTransectionEMP.sum_wg, 2);
    // Navigator.pop();
    
    return true;
  }

}