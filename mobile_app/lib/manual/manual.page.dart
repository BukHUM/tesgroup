import 'package:flutter/material.dart';
// import 'package:flutterapp/printpos/printreceiptbymanual.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

import 'manual.controller.dart';
import 'manual.model.dart';

class ManualPage extends StatefulWidget {
  const ManualPage({super.key});

  @override
  State<ManualPage> createState() => _ManualPageState();
}

class _ManualPageState extends State<ManualPage> {
  ManualController contrl = ManualController();

  @override
  void initState() {
    super.initState();
    contrl.dataid = '';
    contrl.dataType = '';
    contrl.dataName = '';
    contrl.rowid = '';
    contrl.inactive = '0';
    contrl.scanQrBin.initStateBluetooth(context);
    Future.delayed(const Duration(milliseconds: 10),getDATA);
  }
  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    if (contrl.scanQrBin.btSevices.isConnectedBluetooth) {
      contrl.scanQrBin.btSevices.connection?.dispose();
    }
    super.dispose();
  }  

  Widget detectBluetooth(){
    if(contrl.scanQrBin.btSevices.isConnectedBluetooth){
        return IconButton(icon: Icon(Icons.refresh,size: 40.0,color: AppTheme.primary600,),
                onPressed: () {  },);
    } else {
        return IconButton(icon: Icon(Icons.refresh,size: 40.0,color: AppTheme.error,),
                onPressed: () {  },);
    }
  }


  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop(null);
      },
      child: TesScreenScaffold(
        title: 'ทำรายการฉุกเฉิน',
        actions: [
          SizedBox(
            height: 60,
            child: detectBluetooth(),
          ),
        ],
        body: searchData(),
      ),
    );
  }




  Widget btnScanQrCode(){
    if(contrl.dataid=='' || contrl.dataName==contrl.txtClickSelectData){
      return Container();
    } else {
      return Container(
        color: Colors.green[50],
      // decoration: BoxDecoration(
      //   gradient: LinearGradient(
      //     begin: Alignment.topCenter,
      //     end: Alignment.bottomCenter,
      //     stops: [0.0, 1.0],
      //     colors: [
      //       Colors.black12,
      //       Colors.black54,
      //     ],
      //   ),
      // ),
        margin: EdgeInsets.fromLTRB(0, 0, 0, 0),
        alignment: Alignment.bottomCenter,
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
          TextButton(
            style: TextButton.styleFrom(
              foregroundColor: Colors.white,
              backgroundColor: Colors.blue,
            ),
            onPressed: (){
            contrl.scanQR(context, setState).then((qrcode){ 
              if (!mounted) return;
              // contrl.rowid = '';
              // contrl.inactive = '0'; 
              if(qrcode!=''){
                contrl.addQrCodeScanToLocalStorage(context,setState,qrcode,"").then((value) {

                });
              }
            });
          }, child: Container(padding: EdgeInsets.fromLTRB(5, 10, 5, 15),child: Text('สแกน+BT',style: AppTheme.prompt(color: Colors.white) ,) ,),
          ),
          SizedBox(width: 5,),
          TextButton(
            style: TextButton.styleFrom(
              foregroundColor: Colors.white,
              backgroundColor: Colors.yellow.shade700,
            ),
            onPressed: (){
            Services().showDialogEnterData(context, "ไม่มีคิวอาร์", "กรอกน้ำหนักขยะ(กก.)").then((weight){
              if (!mounted) return;
              if(weight==""){
              }
              else{
                contrl.addQrCodeScanToLocalStorage(context,setState,"01-0000000",weight);
              }
            });
          }, child: Container(padding: EdgeInsets.fromLTRB(5, 10, 5, 15),child: Text('ไม่มีคิวอาร์',style: AppTheme.prompt(color: Colors.white) ,) ,),
          ),
          // SizedBox(width: 5,),
          // FlatButton(color: Colors.green, onPressed: (){
          //   Navigator.push(context,MaterialPageRoute(builder: (_) => PrintReceiptByManual(contrl.dataid)));
          // }, child: Container(padding: EdgeInsets.fromLTRB(10, 10, 10, 15),child: Text('พิมพ์',style: AppTheme.prompt(color: Colors.white) ,) ,),
          // ),          
        ],)
      );
    }
  }

  Widget searchData(){
    if(contrl.dataid != ''){
      return Column(children: [
            Container(color: Colors.green[100],height: 50,
            child: TextButton(
                onPressed: () {
                  contrl.filterSearchResults(context, setState, contrl.editingController.text);
                  setState(() {
                    contrl.dataid = '';
                    contrl.dataType = '';
                    contrl.dataName = '';
                  });
                }, child: SizedBox(width: MediaQuery.of(context).size.width, child: Text('สำหรับ : ${contrl.dataName}',style: AppTheme.prompt(fontSize: 11),),) ,
              ),
             ),
             SizedBox(height: 10,),
             Text('คิวอาร์โค้ดที่ต้องการเปลี่ยนข้อมูล (${contrl.datas.length}ถัง)',style: AppTheme.prompt(fontSize: 16, color: AppTheme.primary600),),
              SizedBox(height: 10,),
              Row(children: [
                SizedBox(width: 30,child: Text('#',style: AppTheme.prompt(fontSize: 12),textAlign: TextAlign.center,),),
                SizedBox(width: 5,),
                SizedBox(width: 65,child: Text('คิวอาร์โค้ด',textAlign: TextAlign.left, style: AppTheme.prompt(fontSize: 12),),),
                SizedBox(width: 45,child: Text('นน.ถัง',textAlign: TextAlign.right,style: AppTheme.prompt(fontSize: 12),),),
                SizedBox(width: 55,child: Text('นน.ขยะ',textAlign: TextAlign.right,style: AppTheme.prompt(fontSize: 12),),),
                SizedBox(width: 70,child: Text('นน.ถัง+ขยะ',textAlign: TextAlign.right,style: AppTheme.prompt(fontSize: 12),),),
                SizedBox(width: 60,child: Text('ลบ',textAlign: TextAlign.center,style: AppTheme.prompt(fontSize: 12),),),
              ],),
              SizedBox(height: 5,),
              listTank(),
              btnScanQrCode(),
          ],);
    } else {
      return Column(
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
                    itemCount: contrl.allPOS.length,
                    itemBuilder: (context, index) {
                      return Align(
                      alignment: Alignment.centerLeft,
                      child: TextButton(onPressed: () {
                        // appDebugLog(contrl.host[index].hospital_name);
                        // Navigator.pop(context, contrl.host[index]);
                        setState(() {
                          contrl.dataid = contrl.allPOS[index].id;
                          contrl.dataType = contrl.allPOS[index].type;
                          contrl.dataName = contrl.allPOS[index].name;
                          //contrl.editingController.text = '';
                        });
                        contrl.getAddQrCodeLocalStorage().then((value){
                          contrl.datas = <ManualDataModel>[];
                          setState(() {
                            contrl.datas.addAll(value);
                          });
                        });
                      }, 
                      child: Text(dispName(index)),
                    ),
                      );
                    },
                  ),
                ),
              ],
            );
    }
  }

  String dispName(int i){
    if(contrl.allPOS[i].type=='car'){
      return 'ทะเบียนรถ: ${contrl.allPOS[i].name}';
    }
    if(contrl.allPOS[i].type=='hos'){
      return 'รพ: ${contrl.allPOS[i].name}';
    }
    if(contrl.allPOS[i].type=='fac'){
      return 'ศูนย์: ${contrl.allPOS[i].name}';
    }
    if(contrl.allPOS[i].type=='zon'){
      return 'สาย: ${contrl.allPOS[i].name}';
    }    
    return '';
  }

  Widget listTank(){
    return 
    Expanded(
      child: 
        ListView.builder(
          padding: EdgeInsets.fromLTRB(0, 0, 0, 100),
          shrinkWrap: true,
          itemCount: contrl.datas.length,
          itemBuilder: (context, index) {
            return 
            Container(alignment: Alignment.centerLeft, height: 25,
            child: Row(
              children: [
                SizedBox(width: 10,),
                SizedBox(width: 20,child: Text('${index+1}.',style: AppTheme.prompt(fontSize: 9),),),
                SizedBox(width: 5,),
                SizedBox(width: 65,
                child: Text(
                  contrl.getQrCodeInLocalStorage(contrl.datas[index].qid)
                ,style: AppTheme.prompt(fontSize: 10),),),
                SizedBox(width: 45,
                child: Text(
                  // ""
                  contrl.getTankWeightInLocalStorage(contrl.datas[index].qid)
                  ,style: AppTheme.prompt(fontSize: 9),textAlign: TextAlign.right,),),              
                SizedBox(width: 55,
                child: 
                Text(
                  Services().fnnum((double.parse(contrl.datas[index].wg)-double.parse(contrl.getTankWeightInLocalStorage(contrl.datas[index].qid))),2)
                  ,style: AppTheme.prompt(fontSize: 9),textAlign: TextAlign.right,),
                ),              
                SizedBox(width: 70,
                child: Text(
                  // ""
                  Services().fnnum(
                    //double.parse(contrl.getTankWeightInLocalStorage(contrl.datas[index].qid)) +
                  Services().fnnum(double.parse(contrl.datas[index].wg),2)
                  ,2)
                ,style: AppTheme.prompt(fontSize: 9),textAlign: TextAlign.right,),),              
                SizedBox(width: 60,
                child: 
                TextButton(
                style: TextButton.styleFrom(
                  foregroundColor: Colors.red,
                  padding: EdgeInsets.zero,
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                onPressed: (){
                  String qrcode = contrl.getQrCodeInLocalStorage(contrl.datas[index].qid);
                  Services().alertYesNo(context, 'ลบรายการ!!!', 'ยืนยันลบคิวอาร์ #$qrcode ลบหรือไม่!!!').then((value){
                    if (value != true) return;
                    if (!context.mounted) return;
                    contrl.removeQrCodeScanToLocalStorage(context, setState, index);
                  });
                },
                child: Text('ลบ',style: AppTheme.prompt(fontSize: 10, color: AppTheme.error),)
                ,)
                ,),
              ],)
            );
          },
        ),
    );
  }

  void getDATA(){
    contrl.dataid = '';
    contrl.getDATA().then((value){
      setState(() {
        contrl.duplicatehost.addAll(value);
        contrl.allPOS.addAll(value);
      });
    });

    contrl.getAllQrCodeLocalStorage().then((value) {
      // setState(() {
        contrl.qrCODE.addAll(value);
      // });
    });

    // contrl.getAddQrCodeLocalStorage().then((value){
    //   setState(() {
    //     contrl.datas.addAll(value);
    //   });
    // });    
  }








}
