import 'package:flutter/material.dart';
import 'package:flutterapp/damage/damage.model.dart';

class DamageComponents{


    Widget tableQrCodeAndWeight(context,contrl,setState) {
      List<DamageModel> datas = List();
      datas.addAll(contrl.datas);

      double fontSize = 12;
      double fontSizeData = 11;
      return Column(
        children: <Widget>[
          Text('รายการถังชำรุด / รออนุมัติจำหน่าย',style: TextStyle(color: Colors.black38),),
          DataTable(
            headingRowHeight: 40,
            dataRowHeight: 30,
            columnSpacing: 9.0,
            columns: [
              DataColumn(label: Text('ภาพถ่าย',style: TextStyle(fontSize: fontSize,color: Colors.green),), numeric: false,tooltip: ''),
              DataColumn(label: Text('คิวอาร์โค้ด',style: TextStyle(fontSize: fontSize,color: Colors.green),), numeric: false,tooltip: ''),
              DataColumn(label: Text('นน.ถัง',style: TextStyle(fontSize: fontSize,color: Colors.green),), numeric: false,tooltip: ''),
              DataColumn(label: Text('วันที่แจ้ง  ',style: TextStyle(fontSize: fontSize,color: Colors.green),), numeric: false,tooltip: ''),
              DataColumn(label: Text('   ลบ',style: TextStyle(fontSize: fontSize,color: Colors.green),), numeric: false,tooltip: ''),
            ]
          , rows: datas.map(
            (data) => DataRow(cells: [
                DataCell(
                    Row(
                      children: <Widget>[
                        Container(width: 35, child: iconCamera(contrl,context,data,setState)),
                        SizedBox(width: 5,),
                        Text('#' + data.seq,style:TextStyle(color: Colors.black54, fontSize: fontSizeData),textAlign: TextAlign.center,),
                      ],
                    ),
                    onTap: () {print('Selected ${data.seq}');},
                ),
                DataCell(
                    Text(data.qrcode,style:TextStyle(color: Colors.black54, fontSize: fontSizeData),textAlign: TextAlign.center,), onTap: () {print('Selected ${data.qrcode}');},
                ),
                DataCell(
                    Text(data.tankweight,style:TextStyle(color: Colors.black54, fontSize: fontSizeData),textAlign: TextAlign.center,), onTap: () {print('Selected ${data.tankweight}');},
                ),
              DataCell(
                Container(width: 110, child: Text(data.createdate,style:TextStyle(color: Colors.black54, fontSize: fontSizeData),textAlign: TextAlign.left,)), onTap: () {print('Selected ${data.createdate}');},
              ),
              DataCell(
                  Container(
                    width: 30,
                    child: IconButton(
                      // alignment: Alignment.center,
                      padding: EdgeInsets.all(0.0),
                      icon: iconDelete(data),
                      onPressed: () {contrl.deleteQrCodeScan(context,data,setState);},
                    ),
                  ),                
              )
            ]),
          ).toList(),
          )
        ],
      );
    }


    Widget iconDelete(DamageModel data){
      if(data.status=="1"){
        return Icon(Icons.delete_forever,color: Colors.red,size: 24,);
      } else {
        return Icon(Icons.query_builder,color: Colors.red,size: 25,);
      }
    }

    Widget iconCamera(contrl,context,data,setState){
        return IconButton(padding: EdgeInsets.all(0.0),
        icon: Icon(Icons.photo_camera ,color: Colors.orange,size: 22,),
        onPressed: () {
          contrl.gotoCaptureBinPage(context,data,setState);},
        );
    }    

    Widget btnScanQrBIN(context,contrl,setState){
      // if(selectfacID==null){
      //   return SizedBox(width:0);
      // }
      double halfcol = MediaQuery.of(context).size.width;
      return Container(
        width: halfcol,
        child: RaisedButton(
          onPressed: () {
            contrl.scanQr(context,setState);
            // gotoScanPage();
          },
          shape: RoundedRectangleBorder(
            // borderRadius: BorderRadius.circular(10.0),
            // side: BorderSide(color: Colors.blue.shade500),
          ),
          //textColor: Colors.white,
          padding: const EdgeInsets.all(0.0),
          child: Container(
            // height: 55.0,
            alignment: Alignment.center,
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: <Color>[
                  Color(0xFFCA0000),
                  Color(0xFFFF0000),
                  Color(0xFFFF5555),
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
                new Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: new Image.asset('images/qrcode-white.png',height: 50,)),
                new Text('สแกนคิวอาร์โค้ด' ,style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold,color: Colors.white),textAlign: TextAlign.center,),
              ],
            ),
          ),
        ),
      );
    }







}