import 'package:flutter/material.dart';
import 'package:flutterapp/reqchangepos/reqchangepos.controller.dart';
import 'package:flutterapp/utils/services.dart';

class ReqChangePosPage extends StatefulWidget {
  @override
  _ReqChangePosPageState createState() => _ReqChangePosPageState();
}

class _ReqChangePosPageState extends State<ReqChangePosPage> {
  ReqChangePosController contrl = new ReqChangePosController();



  void initState() {
    this.contrl.dataid = '';
    this.contrl.dataType = '';
    this.contrl.dataName = '';
    this.contrl.rowid = '';
    this.contrl.inactive = '0';
    new Future.delayed(const Duration(milliseconds: 10),getDATA);
    super.initState();
  }



  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text('ร้องขอเปลี่ยนข้อมูลถัง'),
          centerTitle: true,
          actions: [

          ],
        ),
        body: searchData(),
        floatingActionButton: btnScanQrCode(),
        ),
      );
  }


  Widget btnScanQrCode(){
    if(contrl.dataid=='' || contrl.dataName==contrl.txtClickSelectData){
      return Container();
    } else {
      return Container(
        margin: EdgeInsets.fromLTRB(30, 0, 0, 0),
        alignment: Alignment.bottomCenter,
        child: FlatButton(color: Colors.blue, onPressed: (){
          contrl.scanQR(context, setState).then((qr){
            contrl.rowid = '';
            contrl.inactive = '0'; 
            if(qr!=''){contrl.saveDATA(context,setState,qr);}
          });
        }, child: Container(padding: EdgeInsets.fromLTRB(10, 10, 10, 15),child: Text('สแกนคิวอาร์โค้ด',style: TextStyle(color: Colors.white) ,) ,),
        ),
      );    
    }
  }

  Widget searchData(){
    if(this.contrl.dataid != ''){
      return Container(
        child: 
          Column(children: [
            Container(color: Colors.green[100],height: 50,
            child: FlatButton(
                onPressed: () {
                  contrl.filterSearchResults(context, setState, contrl.editingController.text);
                  setState(() {
                    contrl.dataid = '';
                    contrl.dataType = '';
                    contrl.dataName = '';
                  });
                }, child: SizedBox(width: MediaQuery.of(context).size.width, child: Text('ลงถังไว้ที่ : ' + contrl.dataName),) ,
              ),
             ),
             SizedBox(height: 10,),
             Container(
                // height: 35,
                child: Text('คิวอาร์โค้ดที่ต้องการเปลี่ยนข้อมูล ('+contrl.reqData.length.toString()+'ถัง)',style: TextStyle(fontSize: 16,color: Colors.orange),),
              ),
              SizedBox(height: 10,),
              listTank(),
          ],)
      );
    } else {
      return Container(
            child: Column(
              children: <Widget>[
                Padding(
                  padding: const EdgeInsets.all(8.0),
                  child: TextField(
                    onChanged: (value) {
                      contrl.filterSearchResults(context, setState, value);
                    },
                    controller: contrl.editingController,
                    decoration: InputDecoration(
                        labelText: "Search",
                        hintText: "Search",
                        prefixIcon: Icon(Icons.search),
                        border: OutlineInputBorder(
                            borderRadius: BorderRadius.all(Radius.circular(25.0)))),
                  ),
                ),
                Expanded(
                  child: ListView.builder(
                    shrinkWrap: true,
                    itemCount: contrl.host.length,
                    itemBuilder: (context, index) {
                      return 
                      Container(alignment: Alignment.centerLeft, 
                      child: FlatButton(onPressed: () {
                        // print(contrl.host[index].hospital_name);
                        // Navigator.pop(context, contrl.host[index]);
                        setState(() {
                          contrl.dataid = contrl.host[index].id;
                          contrl.dataType = contrl.host[index].type;
                          contrl.dataName = contrl.host[index].name;
                          //contrl.editingController.text = '';
                        });
                      }, 
                      child: Text(dispName(index)),)
                      );
                    },
                  ),
                ),
              ],
            ),
          );
    }
  }

  String dispName(int i){
    if(this.contrl.host[i].type=='car'){
      return 'ทะเบียนรถ: ' + this.contrl.host[i].name;
    }
    if(this.contrl.host[i].type=='hos'){
      return 'รพ: ' + this.contrl.host[i].name;
    }
    if(this.contrl.host[i].type=='fac'){
      return 'ศูนย์: ' + this.contrl.host[i].name;
    }
    if(this.contrl.host[i].type=='zon'){
      return 'สาย: ' + this.contrl.host[i].name;
    }    
    return '';
  }

  Widget listTank(){
    return 
    Expanded(
      child: ListView.builder(
        shrinkWrap: true,
        itemCount: contrl.reqData.length,
        itemBuilder: (context, index) {
          return 
          Container(alignment: Alignment.centerLeft, height: 25,
          child: Row(
            children: [
              SizedBox(width: 10,),
              SizedBox(width: 14,child: Text((index+1).toString()+'.',style: TextStyle(fontSize: 9),),),
              SizedBox(width: 5,),
              SizedBox(width: 70,
              child: Text(contrl.reqData[index].qrcode,style: TextStyle(fontSize: 9),),),
              SizedBox(width: (MediaQuery.of(context).size.width) / 1.70, //-145,
              child: Text(contrl.reqData[index].dataname,style: TextStyle(fontSize: 9),),),
              SizedBox(width: 45,
              child: 
              FlatButton(onPressed: (){
                // Services().alertOK(context, 'ลงถังไว้ที่ ???', contrl.dataName + '');
                // return;
                if(contrl.dataName==''||contrl.dataName==contrl.txtClickSelectData){
                  Services().alertOK(context, 'ลงถังไว้ที่', 'โปรดกดเลือก ลงถังไว้ที่');
                  return;
                }                
                String qr = contrl.reqData[index].qrcode;
                Services().alertYesNo(context, 'ลบรายการ!!!', 'ยืนยันลบคิวอาร์ #'+qr+' ลบหรือไม่!!!').then((value){
                  if(value==true){
                    contrl.rowid = contrl.reqData[index].id;
                    contrl.dataid = contrl.reqData[index].dataid;
                    contrl.dataType = contrl.reqData[index].datatype;
                    contrl.inactive = '1';
                    contrl.saveDATA(context,setState,qr);
                  }
                });
              },
              child: Text('ลบ',style: TextStyle(fontSize: 10, color: Colors.red),)
              ,)
              ,),
            ],)
          );
        },
      ),
    );
  }

  void getDATA(){
    contrl.getDataByUser(context, setState).then((value){
      new Future.delayed(const Duration(milliseconds: 100),(){contrl.getALLName(context, setState);});
    });
  }



  Future<bool> _onWillPop() async {
    // FirstWeightHospitalModel host = new FirstWeightHospitalModel();
    // host.id = "";
    // host.hospital_name = "";
    Navigator.pop(context, null);
    return true;
  }



}