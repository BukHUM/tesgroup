import 'package:flutter/material.dart';

import 'firstweight.model.dart';
import 'hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/material_legacy.dart';

class FirstWeightComponent{
    

    Widget compLblHospitalName(FirstWeightHospitalModel hos) {
      String hosName = '';
      if(hos.hospitalname!=''){
        hosName=hos.hospitalname;
        //if(hos.onsite_name.toString().replaceAll('null', '')!=''){hosName = hosName + ' (' + hos.onsite_name + ')';}
      }
      
      return 
      Container(
        padding: EdgeInsets.fromLTRB(0, 15, 0, 0),
        child: 
        Text(hosName,style: AppTheme.prompt(fontSize: 18,color: AppTheme.primary600),textAlign: TextAlign.center,)
      );
    }

    Widget compTableQrCodeAndWeight(context, contrl, setState) {
      bool showdata = true;
      if(contrl.host.hospitalname=="" || contrl.host.onsitename==""){  
          showdata = false;
      }
      if(contrl.paramsdatatype=='setposition'){showdata = true;}

      if(showdata == false){  
        return Container();
      } else {
          FirstWeightHospitalModel host;
          host = contrl.host;

          if(host.hospitalname!=""){
              return tableQrCodeAndWeight(context,contrl,setState);
          } 
          else {
              if(contrl.paramsdatatype=='setposition'){
                return Container();
              }else{
                return Column(
                  children: <Widget>[
                    Center(heightFactor: 4.0, 
                    child: Text('โปรดเลือกหน่วยงาน-เจ้าของถังมูลฝอย\nเลือกสายงาน-ที่ใช้ถังกลุ่มนี้',style: AppTheme.prompt(color: AppTheme.error,fontSize: 18),textAlign: TextAlign.center,)),
                  ],
                );
              }
          }
      }
    }

    Widget tableQrCodeAndWeight(context,contrl,setState) {
      bool showdata = true;
      if(contrl.host.hospitalname=="" || contrl.host.onsitename=="" || contrl.host.onsitename.toString()=="null"){  
          showdata = false;
      }
      if(contrl.paramsdatatype=='setposition'){showdata = true;}

      if(showdata==false){
          return Container();
      } else {
          List<FirstWeightModel> datas = <FirstWeightModel>[];
          datas.addAll(contrl.datas);

          double fontSize = 12;
          double fontSizeData = 11;
          return Column(
            children: <Widget>[
              Text('รายการน้ำหนักถังตามคิวอาร์โค้ด',style: AppTheme.prompt(color: AppTheme.gray600),),
              DataTable(
                headingRowHeight: 40,
                dataRowMinHeight: 30,
                dataRowMaxHeight: 30,
                columnSpacing: 12,
                columns: [
                  DataColumn(label: Text('#',style: AppTheme.prompt(fontSize: fontSize,color: AppTheme.success),), numeric: false,tooltip: ''),
                  DataColumn(label: Text('คิวอาร์โค้ด',style: AppTheme.prompt(fontSize: fontSize,color: AppTheme.success),), numeric: false,tooltip: ''),
                  DataColumn(label: Text('นน.ถัง',style: AppTheme.prompt(fontSize: fontSize,color: AppTheme.success),), numeric: false,tooltip: ''),
                  DataColumn(label: Text('วันที่บันทึก',style: AppTheme.prompt(fontSize: fontSize,color: AppTheme.success),), numeric: false,tooltip: ''),
                  DataColumn(label: Text('     ลบ',style: AppTheme.prompt(fontSize: fontSize,color: AppTheme.success),), numeric: false,tooltip: ''),
                ]
              , rows: datas.map(
                (data) => DataRow(cells: [
                    DataCell(
                        Text(data.seq,style:AppTheme.prompt(color: AppTheme.gray700, fontSize: fontSizeData),textAlign: TextAlign.center,), onTap: () {print('Selected ${data.seq}');},
                    ),
                    DataCell(
                        Text(data.qrcode,style:AppTheme.prompt(color: AppTheme.gray700, fontSize: fontSizeData),textAlign: TextAlign.center,), onTap: () {print('Selected ${data.qrcode}');},
                    ),
                    DataCell(
                        Text(data.tankweight,style:AppTheme.prompt(color: AppTheme.gray700, fontSize: fontSizeData),textAlign: TextAlign.center,), onTap: () {print('Selected ${data.tankweight}');},
                    ),
                  DataCell(
                    Text(data.createdate,style:AppTheme.prompt(color: AppTheme.gray700, fontSize: fontSizeData),textAlign: TextAlign.center,), onTap: () {print('Selected ${data.createdate}');},
                  ),
                  DataCell(
                      IconButton(
                          // alignment: Alignment.center,
                          padding: EdgeInsets.all(0.0),
                          icon: Icon(Icons.delete_forever,color: Colors.red,size: 25,),
                          onPressed: () {contrl.deleteQrCodeScan(context,data,setState);},
                        ),
                  )
                ]),
              ).toList(),
              )
            ],
          );
      }      
    }

    Widget btnSearchHospital(context,contrl,setState){
      if(contrl.host.hospitalname!=""){
          return Container();
      } else {
          return SizedBox(
            width: MediaQuery.of(context).size.width * .75,
            child: RaisedButton(
              onPressed: () {
                contrl.gotoSelectHospitalPage(context, setState,'hos');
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
                      Color(0xFFFF7400),
                      Color(0xFFFFBF73),
                    ],
                  ),
                  // borderRadius: BorderRadius.all(
                  //   Radius.circular(10.0),
                  // ),
                ),
                padding: const EdgeInsets.only(top: 8.0, bottom: 12.0),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    IconButton(icon: Icon(Icons.search,size: 40.0,color: Colors.white,), onPressed: () { contrl.gotoSelectHospitalPage(context, setState,'hos'); },),
                    // new Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: new Image.asset('images/qrcode-white.png',height: 50,)),
                    Text(contrl.txtOnSite,style: AppTheme.prompt(fontSize: 18, fontWeight: FontWeight.bold,color: Colors.white),textAlign: TextAlign.center,),
                  ],
                ),
              ),
            ),
          );
      }
    }
    
    Widget btnSearchOnSite(context,contrl,setState){
      if(contrl.paramsdatatype=='setposition'){
        return Container();
      }
      if(contrl.host.onsitename!=""){
          return Container();
      } else {
          return Container(
            width: MediaQuery.of(context).size.width * .75,
            margin: EdgeInsets.fromLTRB(0, 15, 0, 0),
            child: RaisedButton(
              onPressed: () {
                contrl.gotoSelectHospitalPage(context, setState,'onsite');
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
                      Color(0xFFFF7400),
                      Color(0xFFFFBF73),
                    ],
                  ),
                  // borderRadius: BorderRadius.all(
                  //   Radius.circular(10.0),
                  // ),
                ),
                padding: const EdgeInsets.only(top: 8.0, bottom: 12.0),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    IconButton(icon: Icon(Icons.search,size: 40.0,color: Colors.white,), onPressed: () { contrl.gotoSelectHospitalPage(context, setState,'onsite'); },),                
                    // new Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: new Image.asset('images/qrcode-white.png',height: 50,)),
                    Text('สายงาน(ที่ใช้ถังกลุ่มนี้)' ,style: AppTheme.prompt(fontSize: 18, fontWeight: FontWeight.bold,color: Colors.white),textAlign: TextAlign.center,),
                  ],
                ),
              ),
            ),
          );
      }
    }

    Widget txtBinNumber(context,contrl,setState){
      if(contrl.host.hospitalname =="" || contrl.host.onsitename ==""){
          return Container();
      } else {
          double halfcol = MediaQuery.of(context).size.width * .83;
          return
          Container(
            padding: EdgeInsets.fromLTRB(15, 0, 15, 0),
            width: halfcol,
            color: Colors.white30,
            child: TextField(
              controller: contrl.fieldBinNumber,
              textAlign: TextAlign.center,
              decoration: InputDecoration(
                  labelText: 'กรอกเบอร์ถัง',
                  labelStyle: AppTheme.prompt(
                    color: AppTheme.success,
                  )),
            ),
          );
      }
    }

    Widget btnScanQrBIN(context,contrl,setState){
      bool showdata = true;
      if(contrl.host.hospitalname =="" || contrl.host.onsitename ==""){  
          showdata = false;
      }
      if(contrl.paramsdatatype=='setposition' && contrl.host.hospitalname !=""){showdata = true;}

      if(showdata == false){
          return Container();
      } else {
          double halfcol = MediaQuery.of(context).size.width * .75;
          return Container(
            width: halfcol,
            margin: EdgeInsets.fromLTRB(0, 15, 0, 15),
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
                      Color(0xFFFF7400),
                      Color(0xFFFFBF73),
                    ],
                  ),
                  // borderRadius: BorderRadius.all(
                  //   Radius.circular(10.0),
                  // ),
                ),
                padding: const EdgeInsets.only(top: 8.0, bottom: 12.0),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: Image.asset('images/qrcode-white.png',height: 40,)),
                    // new Container(padding: EdgeInsets.fromLTRB(0, 3, 10, 0), child: new Image.asset('images/qrcode.png',height:  28,)),
                    // new Text('สแกนคิวอาร์โค้ดถัง' ,style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold,color: Colors.white,shadows: ),textAlign: TextAlign.center,),
                    Text(
                      'สแกนคิวอาร์โค้ดถัง',
                      style: AppTheme.prompt(
                        fontSize: 18, fontWeight: FontWeight.bold,color: Colors.white,
                      ).copyWith(
                        shadows: <Shadow>[
                          Shadow(
                            offset: Offset(2.0, 2.0),
                            blurRadius: 3.0,
                            color: Color.fromARGB(255, 0, 0, 0),
                          ),
                          Shadow(
                            offset: Offset(2.0, 0.0),
                            blurRadius: 18.0,
                            color: Color.fromARGB(125, 0, 0, 255),
                          ),
                        ],
                      ),
                    ),                
                  ],
                ),
              ),
            ),
          );
      }
    }




















}