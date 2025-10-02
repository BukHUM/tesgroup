import 'package:flutter/material.dart';
import 'package:flutterapp/utils/services.dart';
import 'checkinprepare.comtroller.dart';
import 'checkinprepare.model.dart';




class CheckInPrepareComponent {
  String selectfacID;
  // TankChangeServiceResultGroupData dataBin = new TankChangeServiceResultGroupData();
  // String selectfacNAME;

  
  
  
    Widget dataTableCheckIN(List<MapDataLocalCheckIN> datas,context) {
      double halfcol = MediaQuery.of(context).size.width / 1.1;
      return Container(
        width: halfcol,
        child: DataTable(
          // columnSpacing: 0.0,
          // horizontalMargin: 0.0,
          headingRowHeight: 25.0,
          // columnSpacing: 10,
          dataRowHeight: 25.0,
          columns: [
            DataColumn(label: Text('ชื่อพนักงาน',style: TextStyle(),), numeric: false, tooltip: ''),
            DataColumn(label: Text('วัน-เวลาที่สแกน'), numeric: false, tooltip: ''),
          ],
          rows: datas
              .map(
                (data) => DataRow(
                  cells: [
                    DataCell(
                      Text(data.fullname,style: TextStyle(fontSize: 10,color: Colors.orange.shade300),), 
                      onTap: () {
                      print('Selected ${data.fullname}');
                    }),
                    DataCell(
                      Text(data.checkin,style: TextStyle(fontSize: 10,color: Colors.orange.shade300),), 
                      onTap: () {
                      print('Selected ${data.checkin}');
                    }),
                  ],
                ),
              )
              .toList(),
        ),
      );
    }
    
    Widget btnScanQrCheckIN(context,contrl,setState) {
      double halfcol = MediaQuery.of(context).size.width / 2;
      return Container(
        width: halfcol,
        child: RaisedButton(
          onPressed: () {
            // gotoScanPage();
            contrl.scanQr(context,setState,"checkin");
          },
          shape: RoundedRectangleBorder(
            // borderRadius: BorderRadius.circular(10.0),
            side: BorderSide(color: Colors.orange.shade500),
          ),
          //textColor: Colors.white,
          padding: const EdgeInsets.all(0.0),
          child: Container(
            width: 300.0,
            // height: 85.0,
            alignment: Alignment.center,
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: <Color>[
                  Color(0xFFF57F17),
                  Color(0xFFFDD835),
                ],
              ),
              // borderRadius: BorderRadius.all(
              //   Radius.circular(10.0),
              // ),
            ),
            padding: const EdgeInsets.only(top: 8.0, bottom: 11.0),
            child: new Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: <Widget>[
                new Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: new Image.asset('images/qrcode.png',height:  28,)),
                // new SizedBox(width: 10,),
                new Text('สแกนบัตรพนักงาน \n รถเก็บขน และ UPS',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
              ],
            ),
          ),
        ),
      );
    }
  // -------------------------------------------------------------------------------------------------------------------------------------------------
  
  
  
  
  
  
   
  
  
    Widget selectFactory(contrl,setState,context) {
        List<SelectFactory> dt = contrl.dtFac;
        double halfcol = MediaQuery.of(context).size.width / 1.11;
        if(dt==null){dt=List();}
        Widget resWidget;
          resWidget = Container(
            color: Colors.grey.shade300,
            width: halfcol,
            child: DropdownButtonHideUnderline(
              child: ButtonTheme(
                alignedDropdown: true,
                child: DropdownButton<String>(
                      hint: Text('โปรดเลือกโรงกำจัด'),
                      value: selectfacID,
                      items: dt.map((SelectFactory value) {
                      return new DropdownMenuItem<String>(value: value.factoryid.toString()  ,child: new Text(value.factoryname),);}).toList(), 
                      onChanged: (facID){
                        // print(facID); 
                        setState((){selectfacID = facID;});
                        contrl.getDTchange(setState,context,facID);
                      }),
              ),
            ),
          );
        return resWidget;
      }
  
  
    Widget dataTableBIN(contrl,setState,context) {
      double halfcol = MediaQuery.of(context).size.width / 2.25;
      return 
        Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Stack(
              children: <Widget>[
                // Container(
                //   alignment: Alignment.topCenter,
                //   margin: EdgeInsets.fromLTRB(3, 8, 0, 0),
                //   width: halfcol,
                //   // height: 240,
                //   child: tableTankFac(contrl,setState,context),
                // ),
                Container(
                  alignment: Alignment.topCenter,
                  margin: EdgeInsets.fromLTRB(halfcol+8, 8, 0, 0),
                  width: halfcol,
                  child: tableTankCar(contrl,setState,context),
                ),
              ],
            )
          ],
        );
    }
    Widget tableTankFac(contrl,setState,context){
      List<TankChangeServiceModel> group1 = contrl.dataBin.group1;
      List<TankChangeServiceModel> group = new List(); 
      int i = 0;
      for (var item in group1) {
        if (item.id != "0"){
            i++;
            item.no = i.toString();
            group.add(item);
          }
      }
      return  Container(
        color: Colors.green.shade50,
        child: DataTable(
            dataRowHeight: 25.0,
            columnSpacing: 5.0,
            horizontalMargin: 15.0,
            headingRowHeight: 30.0,
            columns: [
              DataColumn(label: Text('รายการถัง-ในโรงกำจัด',style: TextStyle(fontSize: 12, color: Colors.green),textAlign: TextAlign.center,), numeric: false, tooltip: ''),
            ],
            rows: group
              .map(
                (data) => DataRow(
                  cells: [
                    DataCell(
                        Container(
                          alignment: Alignment.center,
                          child: Text(data.no + '.  ' + data.qr,style: TextStyle(color: Colors.green.shade500,fontSize: 10),textAlign: TextAlign.center,),
                        ), onTap: () {
                      print('Selected ${data.qr}');
                    }),
                  ],
                ),
              )
                .toList(),
          ),
      );
    }
    Widget tableTankCar(contrl,setState,context){
      List<TankChangeServiceModel> group = contrl.dataBin.group2;
      int i = 0;
      for (var item in group) {
        i++;
        item.no = i.toString();
      }      
      return  Container(
        color: Colors.blue.shade50,
        child: DataTable(
            dataRowHeight: 22.0,
            columnSpacing: 5.0,
            horizontalMargin: 15.0,
            headingRowHeight: 30.0,
            columns: [
              DataColumn(label: Text('รายการถัง-ในรถเก็บขน',style: TextStyle(fontSize: 12, color: Colors.blue.shade500),textAlign: TextAlign.center,), numeric: false, tooltip: ''),
            ],
            rows: group
              .map(
                (data) => DataRow(
                  cells: [
                    DataCell(
                        Container(
                          // color: Colors.red,
                          alignment: Alignment.center,
                          // width: 89.0,
                          child: txtQrToCar(data),
                        ), onTap: () {
                      print('Selected ${data.qr}');
                    }),
                  ],
                ),
              )
                .toList(),
          ),
      );
    }    

    Widget txtQrToCar(TankChangeServiceModel data){
      if(data.newscan=='0'){
        return new Text(data.no + '.  ' + data.qr,style: TextStyle(color: Colors.blue.shade500,fontSize: 10),textAlign: TextAlign.center,);
      } else {
        return new Text('* ' + data.no + '.  ' + data.qr,style: TextStyle(color: Colors.blue.shade500,fontSize: 10),textAlign: TextAlign.center,);
      }
    }

    Widget btnScanQrBIN(context,contrl,setState,) {
      // if(selectfacID==null){
      //   return SizedBox(width:0);
      // }
      double halfcol = MediaQuery.of(context).size.width / 2;
      return Container(
        width: halfcol,
        child: RaisedButton(
          onPressed: () {
            contrl.scanQr(context,setState,"tanktocar");
            // gotoScanPage();
          },
          shape: RoundedRectangleBorder(
            // borderRadius: BorderRadius.circular(10.0),
            side: BorderSide(color: Colors.blue.shade500),
          ),
          //textColor: Colors.white,
          padding: const EdgeInsets.all(0.0),
          child: Container(
            // height: 55.0,
            alignment: Alignment.center,
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: <Color>[
                  Color(0xFF00B0FF),
                  Color(0xFF80D8FF),
                ],
              ),
              // borderRadius: BorderRadius.all(
              //   Radius.circular(10.0),
              // ),
            ),
            padding: const EdgeInsets.only(top: 8.0, bottom: 12.0),
            child: new Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: <Widget>[
                new Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: new Image.asset('images/qrcode.png',height:  28,)),
                new Text('สแกนถัง (นำถังขึ้นรถ)\nทะเบียน: ' + contrl.carNo ,style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold),textAlign: TextAlign.center,),
              ],
            ),
          ),
        ),
      );
    }
  
  

  
  
  
  
  
  
  
  
  }
  