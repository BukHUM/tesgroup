import 'package:flutter/material.dart';
import 'package:flutterapp/change/change.controller.dart';
import 'package:flutterapp/change/change.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/utils/geolocate.services.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';


class Change extends StatefulWidget {
  final HospitalsModel parameters;

  const Change({super.key, required this.parameters});

  @override
  State<Change> createState() => _ChangeState();
}

class _ChangeState extends State<Change> {
  ProgressDialog? pr;
  List<TankChangeModel> dataGroup1 = <TankChangeModel>[];
  List<TankChangeModel> dataGroup2 = <TankChangeModel>[];

  String titleAppbar = 'ลงถัง(???)';
  String titleBody = '???';
  late Position pos;
  String qty = '0';

  @override
  void initState() {
    super.initState();
    Future.delayed(const Duration(milliseconds: 10), getData);
    
    if(widget.parameters.dtgroup=='hos'){titleAppbar='โรงพยาบาล';titleBody=widget.parameters.hospitalname;}
    if(widget.parameters.dtgroup=='fac'){titleAppbar='โรงกำจัด';titleBody=widget.parameters.factoryname;}
  }

  @override
  Widget build(BuildContext context) {


    return TesScreenScaffold(
      title: 'ลงถังไว้$titleAppbar',
      actions: [
        IconButton(
          tooltip: 'โหลดใหม่',
          icon: const Icon(Icons.refresh),
          onPressed: () => getData(),
        ),
      ],
      body: ListView(
        children: <Widget>[
          const SizedBox(height: 12.0,),
          Text(
            titleBody,
            textAlign: TextAlign.center,
            style: AppTheme.prompt(fontSize: 14, color: AppTheme.primary600),
          ),
          const SizedBox(height: 15.0,),
          Row(
            children: <Widget>[
              Expanded(
                child: Center(
                  child: Text('รายการถังใน$titleAppbar', style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray700)),
                ),
              ),
              Expanded(
                child: Center(
                  child: Text('รายการถังในรถ TES.', style: AppTheme.prompt(fontSize: 11, color: AppTheme.primary600)),
                ),
              ),
            ],
          ),
          Stack(children: <Widget>[
            Container(padding: EdgeInsets.all(10.0), alignment: Alignment.topRight,child: dataTableGroup(dataGroup2,AppTheme.primary600,AppTheme.primary500),),
          ],),
        ],
      ),
      bottomNavigationBar: TesBottomBar(
        child: Row(children: <Widget>[
        Expanded(child: 
          btnScanQrToHospital(),
        ),
      ],),),
    );
  }


  Widget dataTableGroup(List<TankChangeModel> dataGroup1,Color headColor,Color dataColor) {
    int i = 1;
    List<TankChangeModel> dataGroup = <TankChangeModel>[];
    for (var item in dataGroup1) {
      item.no = i.toString();
      if(item.id!="0"){dataGroup.add(item);i++;}
    }
    
      // if(dataGroup.length<=0){
      //   TankChangeModel empty = new TankChangeModel();
      //   empty.qr = '';
      //   empty.tankid = '';
      //   empty.tankweight = '';
      //   dataGroup.add(empty);
      //   dataGroup.add(empty);
      //   dataGroup.add(empty);
      // }

    return Container(
      padding: EdgeInsets.fromLTRB(0, 5, 0, 0),
      width: (MediaQuery.of(context).size.width-40) / 2, //185.5
      child: DataTable(
        //columnSpacing: 0.0,
        horizontalMargin: 0.0,
        headingRowHeight: 25.0,
        dataRowMinHeight: 28,
        dataRowMaxHeight: 28,
        columnSpacing: 0,
        columns: [
          // DataColumn(label: Container(height: 60.0, child: Text('#',style: TextStyle(color: headColor),)), numeric: false, tooltip: ''),
          DataColumn(label: SizedBox(height: 60.0, child: Text('คิวอาร์โค้ด',style: AppTheme.prompt(color: headColor, fontSize: 11),)), numeric: false, tooltip: ''),
          DataColumn(label: SizedBox(height: 60.0, child: Text('นน.ถัง(กก.)',style: AppTheme.prompt(color: headColor, fontSize: 11),)), numeric: true, tooltip: ''),
        ],
        rows: dataGroup
            .map(
              (data) => DataRow(
                cells: [
                  DataCell(
                      Container(
                        // color: Colors.red,
                        alignment: Alignment.centerLeft,
                        // width: 125.0,
                        child: Text(
                          (data.id=="0"?'(?)   ':'${data.no}.  ') + data.qr,style: AppTheme.prompt(color: dataColor,fontSize: 11.0),
                        ),
                      ), onTap: () {
                    appDebugLog('Selected ${data.qr}');
                  }),
                  DataCell(
                      Container(
                        // color: Colors.red,
                        alignment: Alignment.centerRight,
                        // width: 60.0,
                        child: Text(
                          data.tankweight,style: AppTheme.prompt(color: dataColor,fontSize: 11.0),
                        ),
                      ), onTap: () {
                    appDebugLog('Selected ${data.tankweight}');
                  }),
                ],
              ),
            )
            .toList(),
      ),
    );
  }

  Widget btnScanQrToHospital() {
    return TesGradientActionButton(
      label: widget.parameters.dtgroup=='hos'
          ? 'ลงถังไว้ $titleAppbar ($qty ถัง)'
          : 'ลงถังไว้ $titleAppbar',
      height: 50,
      gradientColors: const [Color(0xFFF57F17), Color(0xFFFDD835)],
      onPressed: () {
        
        TankChangeService().scanQr(context,'hos_fac',widget.parameters,dataGroup2,pos)
        .then((res) {
          if (res == null) return;
          List<TankChangeModel> tmpDataGroup = <TankChangeModel>[];
          String qr = res.qr;
          for(TankChangeModel tmp in dataGroup2){
            if(tmp.qr!=qr){
              tmpDataGroup.add(tmp);
            }
          }
          setState(() {
            qty = res.qtyscan;
            dataGroup1.add(res);
            dataGroup2 = tmpDataGroup;
          });
                });
      },
    );
  }
  
  void getData() async {
    // pr = new ProgressDialog(context);
    // pr = ProgressDialog(context,
    //     type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
    var pr = Services().loadingService(context);
    await pr.show();
    setState(() {
      dataGroup1 = <TankChangeModel>[];
      dataGroup2 = <TankChangeModel>[];
    });
    
    GeoLocateServices gps = GeoLocateServices();
    gps.getUserLocation().then((p){
        if (!mounted) return;
        pos = p;
        final tnid = widget.parameters.id;
        final dtgroup = widget.parameters.dtgroup;
        final groupID = widget.parameters.groupid();
        TankChangeService().getTankChange(dtgroup, groupID, context,tnid).then((value) {
          if (!mounted) return;
          pr.hide();
          // appDebugLog('group1: ' + value.group1.length.toString());
          // appDebugLog('group2: ' + value.group2.length.toString());
          setState(() {
            qty = value.qtyscan;
            dataGroup1 = value.group1;
            dataGroup2 = value.group2;
          });
        }).catchError((onError) {
          if (!mounted) return;
          pr.hide();
          appDebugLog(onError);
        });
    }).catchError((onError){
      if (!mounted) return;
      pr.hide();
      Services().alertOK(context, 'GPS Error!!!', 'GPS ผิดพลาด!!!').then((value){
        if (!mounted) return;
        Navigator.of(context).pop();
      });
    });

  }
}
