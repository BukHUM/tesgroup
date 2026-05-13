import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.component.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';


class CheckInPrepare extends StatefulWidget {
  @override
  _CheckInPrepareState createState() => _CheckInPrepareState();
}

class _CheckInPrepareState extends State<CheckInPrepare> {
  // List<MapDataLocalCheckIN> datas = new List();
  CheckInPrepareComponent compnt = new CheckInPrepareComponent();
  CheckInPrepareController contrl = new CheckInPrepareController();
  
  

  @override
  void initState() {
    setState(() {
      contrl.dataBin.group1 = List();
      contrl.dataBin.group2 = List();
      contrl.datas = List();
      contrl.dtFac = List();
    });
    new Future.delayed(const Duration(milliseconds: 10), getData);
    super.initState();
  }
  getData() {
      contrl.getdtFac(context,setState);
      // .then((value){
      //   setState(() {
      //     contrl.dtFac = value;
      //   });
      // });
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
            centerTitle: true,
            actions: [
              // Container(
              //     padding: EdgeInsets.fromLTRB(0.0, 0.0, 5.0, 0.0),
              //     child: IconButton(
              //         icon: Container(
              //           color: Colors.white,
              //           padding: EdgeInsets.all(2.0),
              //           child: Image.asset('images/qrcode.png'),
              //         ),
              //         onPressed: () {
              //           // gotoScanPage();
              //         }))
            ],
            title: Text(
              'สแกนเข้างาน / อุปกรณ์ขึ้นรถ',
            )),
        body: Center(
          child: SingleChildScrollView(
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: <Widget>[
                Column(
                  children: <Widget>[

                    Container(
                      padding: EdgeInsets.all(10),
                      color: Colors.grey.shade100,
                      child:
                      Column(                    
                        children: <Widget>[
                          SizedBox(height: 0.0,),
                          Text('รายการสแกนเข้างาน / อุปกรณ์ขึ้นรถ',style:TextStyle(fontSize: 16.0, color: Colors.orange[500]),),
                          // SizedBox(height: 15.0,),
                          // compnt.btnScanQrCheckIN(),
                          SizedBox(height: 15.0,),
                          compnt.dataTableCheckIN(contrl.datas,context),
                          SizedBox(height: 15.0,),
                        ],
                      ),
                    ),


                    SizedBox(height: 30.0,),


                    Container(
                      padding: EdgeInsets.all(10),
                      color: Colors.grey.shade100,
                      child:
                      Column(
                        children: <Widget>[
                          Text('รายการสแกนถังมูลฝอย ขึ้นรถแล้ว '+ contrl.newscan +' ถัง',style:TextStyle(fontSize: 16.0, color: Colors.green.shade700),),
                          SizedBox(height: 10.0,),
                          compnt.selectFactory(contrl,setState,context),
                          // SizedBox(height: 15.0,),
                          // compnt.btnScanQrBIN(),
                          SizedBox(height: 10.0,),
                          compnt.dataTableBIN(contrl,setState,context),
                          SizedBox(height: 15.0,),
                        ],
                      ),
                    ),



                    // SizedBox(height: 200.0,),


                  ],
                ),
              ],
            ),
          ),
        ),
        bottomNavigationBar: BottomAppBar(
          color: Colors.green.shade100,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Row(
                children: <Widget>[
                  compnt.btnScanQrCheckIN(context,contrl,setState),
                  compnt.btnScanQrBIN(context,contrl,setState),
                ],
              )
            ],
          ),
        ),        
      ),
    );
  }






  Future<bool> _onWillPop() async {
    Navigator.of(context).pop(contrl.isNeedCheckIN);
    return true;
  }



}