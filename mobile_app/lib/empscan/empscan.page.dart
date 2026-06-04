import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.page.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class EmpScan extends StatefulWidget {
  final HospitalsModel parameters;
  const EmpScan({super.key, required this.parameters});

  @override
  State<EmpScan> createState() => _EmpScanState();
}

class _EmpScanState extends State<EmpScan> {
  List<EmpScanModel> datas = <EmpScanModel>[];
  ResultTransectionEMP resultTransectionEMP = ResultTransectionEMP();
  bool _isLoading = true;
  bool _isDeleting = false;

  @override
  void initState() {
    super.initState();
    resultTransectionEMP.datas = <EmpScanModel>[];
    resultTransectionEMP.countCAR = '0';
    resultTransectionEMP.countDRIVER = '0';
    resultTransectionEMP.countWORKER = '0';
    resultTransectionEMP.countsign = 0;
    resultTransectionEMP.counttank = 0;
    resultTransectionEMP.sumwg = 0;

    Future.delayed(const Duration(milliseconds: 100), getData);
  }

  @override
  Widget build(BuildContext context) {
    //appDebugLog(widget.parameters.toJson());
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        widget.parameters.sumwg = resultTransectionEMP.sumwg.toString();
        Navigator.of(context).pop(widget.parameters);
      },
      child: TesScreenScaffold(
        title: 'ทำรายการเก็บขน',
        actions: [
          IconButton(
            tooltip: 'โหลดใหม่',
            icon: const Icon(Icons.refresh),
            onPressed: () => getData(),
          ),
        ],
        body: LayoutBuilder(
          builder: (context, constraints) {
            return SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              child: ConstrainedBox(
                constraints: BoxConstraints(minHeight: constraints.maxHeight),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: <Widget>[
                      if (_isLoading || _isDeleting) _statusBanner(),
                      Text('สแกนบัตรพนักงาน', style: AppTheme.prompt(fontSize: 24, color: AppTheme.gray800)),
                      const SizedBox(height: 8),
                      Text('สำหรับเข้าเก็บขน-มูลฝอย', style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray600)),
                      const SizedBox(height: 18),
                      Text(widget.parameters.hospitalname, textAlign: TextAlign.center, style: AppTheme.prompt(fontSize: 15, color: AppTheme.primary600)),
                      const SizedBox(height: 30),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: <Widget>[
                          btnScanQrCAR(),
                          const SizedBox(width: 5.0),
                          btnScanQrDRIVER(),
                          const SizedBox(width: 5.0),
                          btnScanQrWORKER(),
                        ],
                      ),
                      const SizedBox(height: 25.0),
                      dataTableCheckIN(),
                    ],
                  ),
                ),
              ),
            );
          },
        ),
        bottomNavigationBar: TesBottomBar(
          child: btnGotoTransection(),
        ),
      ),
    );
  }


  Widget btnScanQrCAR() {
    return SizedBox(
      width: (MediaQuery.of(context).size.width / 3) - 15,
      child: TesGradientActionButton(
        height: 52,
        label: 'ทะเบียน\nรถยนต์ (${resultTransectionEMP.countCAR})',
        gradientColors: const [AppTheme.primary700, AppTheme.primary500],
        onPressed: () => gotoScan('car_no'),
      ),
    );
  }

  Widget btnScanQrDRIVER() {
    return SizedBox(
      width: (MediaQuery.of(context).size.width / 3) - 15,
      child: TesGradientActionButton(
        height: 52,
        label: 'พนักงาน\nขับรถ (${resultTransectionEMP.countDRIVER})',
        gradientColors: const [AppTheme.primary700, AppTheme.primary500],
        onPressed: () => gotoScan('driver'),
      ),
    );
  }

  Widget btnScanQrWORKER() {
    return SizedBox(
      width: (MediaQuery.of(context).size.width / 3) - 15,
      child: TesGradientActionButton(
        height: 52,
        label: 'พนักงาน\nเก็บขน (${resultTransectionEMP.countWORKER})',
        gradientColors: const [AppTheme.primary700, AppTheme.primary500],
        onPressed: () => gotoScan('worker'),
      ),
    );
  }

  Widget btnGotoTransection() {
    return SizedBox(
      width: MediaQuery.of(context).size.width,
      child: TesGradientActionButton(
        height: 56,
        label:
            'เก็บขน ${Services().fnnum(resultTransectionEMP.counttank,0)} ถัง / นน. ${Services().fnnum(resultTransectionEMP.sumwg,2)} กก.',
        gradientColors: AppGradients.hospital,
        onPressed: () => gotoHospTransectionPage(),
      ),
    );
  }

  Widget dataTableCheckIN() {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    return DataTable(
      columnSpacing: 15.0,
      columns: [
        DataColumn(
            label: Text(
              'รายการ',
              style: AppTheme.prompt(fontSize: 14, color: AppTheme.primary600),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'ชื่อพนักงาน',
              style: AppTheme.prompt(fontSize: 14, color: AppTheme.primary600),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text('วันเวลา-สแกน', style: AppTheme.prompt(fontSize: 14, color: AppTheme.primary600)),
            numeric: false,
            tooltip: ''),
        DataColumn(label: Text(''), numeric: false, tooltip: ''),
      ],
      rows: datas
          .map(
            (data) => DataRow(
              cells: [
                DataCell(
                    Text(
                      data.prename,
                      style: AppTheme.prompt(
                        color: EmpSacnController().setColor(data),
                      ),
                    ), onTap: () {
                  appDebugLog('Selected ${data.prename}');
                }),
                DataCell(
                    Text(
                      data.localname,
                      style: AppTheme.prompt(
                        color: EmpSacnController().setColor(data),
                      ),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.localname}');
                }),
                DataCell(
                    Text(
                      data.scandate,
                      style: AppTheme.prompt(
                        color: EmpSacnController().setColor(data),
                      ),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.scandate}');
                }),
                DataCell(
                    //Text('',)
                    SizedBox(
                      width: 0.0,
                      child: IconButton(
                        padding: EdgeInsets.all(0.0),
                        icon: const Icon(Icons.delete_forever,color: AppTheme.error,size: 30,),
                        onPressed: () {showDialogDelete(data);},
                      ),
                    )
                    , onTap: () {
                  appDebugLog('delete');
                  showDialogDelete(data);
                }),
              ],
            ),
          )
          .toList(),
    );
  }

  void gotoScan(String dtgroup) {
    if(resultTransectionEMP.countsign>2){
      Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์ครบ 3 แล้ว!!! จึงสแกนไม่ได้อีกต่อไป!!!', 10, true);
      return;
    }     
    var param2 = {"dt_group": dtgroup, "transection_id": widget.parameters.id};
    EmpSacnController emp = EmpSacnController();
    emp.gotoScanPage(widget.parameters, param2, context).then((res) {
      appDebugLog("gotoScan() : $res");
      if (res != null) {
        setValue(emp.fillData(res));
      }
    }).catchError((err) {
      appDebugLog('error!!! gotoScan() : $err');
    });
  }

  Widget _statusBanner() {
    final text = _isDeleting ? 'กำลังลบรายการ…' : 'กำลังโหลดข้อมูล…';
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 16,
            height: 16,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(text, style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600)),
        ],
      ),
    );
  }

  Future<void> getData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _isDeleting = false;
    });
    try {
      final emp = EmpSacnController();
      final transectionid = widget.parameters.id.toString();
      final res = await emp.getData(transectionid, context);
      if (!mounted) return;
      setValue(res);
    } catch (err) {
      appDebugLog('error4!!! getData(): $err');
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  void setValue(ResultTransectionEMP res) {
    setState(() {
      resultTransectionEMP = res;
    });
  }

  void showDialogDelete(EmpScanModel data){
    if(resultTransectionEMP.countsign>2){
      Services().flushBarAlert(context, 'คำเตือน!!!', 'เนื่องจากลงลายเซ็นต์ครบ 3 แล้ว!!! จึงสแกนไม่ได้อีกต่อไป!!!', 10, true);
      return;
    }     
    Services().showDialogConfirm(context, 'ลบรายการ!!!', 'ยืนยันลบรายการหรือไม่?')
    .then((value){
      if(value==true){
        deleteData(data);
      }
    });
  }

  Future<void> deleteData(EmpScanModel data) async {
    if (_isDeleting || _isLoading) return;
    setState(() {
      _isDeleting = true;
      _isLoading = false;
    });
    try {
      final emp = EmpSacnController();
      final res = await emp.deleteData(data.rowid, context);
      if (!mounted) return;
      setValue(res);
    } catch (err) {
      appDebugLog('error!!! deleteData(): $err');
    } finally {
      if (mounted) {
        setState(() => _isDeleting = false);
      }
    }
  }

  void gotoHospTransectionPage(){
    // Services().getGlobalVariable(Services().keyCarID).then((value){
    //   appDebugLog('value---------------------------');
    //   appDebugLog(value);
    // });
    if(resultTransectionEMP.countCAR=='0' || resultTransectionEMP.countDRIVER=='0' || resultTransectionEMP.countWORKER=='0'){
      Services().alertOK(context, 'สแกนบัตร!!!', 'โปรดสแกนให้ครบ!!!');
    } else {

      // EmpScanModel aaa = resultTransectionEMP.datas[0];
      // appDebugLog(aaa.dt_group);
      // appDebugLog(aaa.pre_name);
      // appDebugLog(aaa.local_name);
      // appDebugLog('***********************************************');
      // appDebugLog(widget.parameters.tankcar);

      MaterialPageRoute materialPageRoute =
          MaterialPageRoute(builder: (BuildContext context) => HospTransction(parameters: widget.parameters, resultTransectionEMP:resultTransectionEMP));
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            calcOnComback(value);
            //getData();
          });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton    
    }
  }

  calcOnComback(List<HospTransectionModel> res){
    //List<HospTransectionModel> res = value;
    resultTransectionEMP.counttank = 0;
    resultTransectionEMP.sumwg = 0;
    int counttank = 0;
    double sumwg = 0;
    for(int i=0;i<res.length; i++){
      counttank++;
      sumwg += double.parse(res[i].wasteweight);
    }
    setState(() {
      resultTransectionEMP.counttank = counttank;
      resultTransectionEMP.sumwg = sumwg;
    });    
  }


}
