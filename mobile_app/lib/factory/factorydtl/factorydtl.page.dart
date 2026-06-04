import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.controller.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/hosptransection.controller.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
import 'package:flutterapp/signature/signature.page.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class FactoryDTLPage extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  const FactoryDTLPage({
    super.key,
    required this.parameters,
    required this.resultTransectionEMP,
  });

  @override
  State<FactoryDTLPage> createState() => _FactoryDTLPageState();
}

class _FactoryDTLPageState extends State<FactoryDTLPage> {
  List<HospTransectionModel> datas = <HospTransectionModel>[];
  ScrollController scrollController = ScrollController();
  late ResultTransectionEMP resultTransectionEMP;
  double totalTankWeight = 0;
  double totalWasteWeight = 0;
  bool _isLoading = true;





  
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

    super.initState();
    Future.delayed(const Duration(milliseconds: 10), getData);
  }








  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
        title: 'รายการกำจัดมูลฝอย',
        actions: [
          IconButton(
            tooltip: 'โหลดใหม่',
            icon: const Icon(Icons.refresh),
            onPressed: () => unawaited(getData()),
          ),
        ],
        body: ListView(
          shrinkWrap: true,
          controller: scrollController,
          //reverse: true,
          children: <Widget>[
            if (_isLoading) _loadingBanner(),
            const SizedBox(height: 20),
            Column(
              mainAxisSize: MainAxisSize.min,
              children: <Widget>[
                //Text('รายการบันทึกน้ำหนักมูลฝอย'),
                Text(
                  widget.parameters.hospitalname,
                  style: GoogleFonts.prompt(
                    color: AppTheme.primary600,
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                SizedBox(height: 3.0,),
                //Text('รายการบันทึกน้ำหนักมูลฝอย',style: TextStyle(color: Colors.black45,fontSize: 12.0),),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text(
                      'น้ำหนักขยะทั้งหมด   ',
                      style: GoogleFonts.prompt(color: AppTheme.gray600),
                    ),
                    Text(
                      Services().fnnum(totalWasteWeight, 2),
                      style: GoogleFonts.prompt(
                        color: AppTheme.primary600,
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    Text(' กก.', style: GoogleFonts.prompt(color: AppTheme.gray600)),
                  ],
                ),
                SizedBox(height: 5,),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    Text('น้ำหนักถัง   ',style: AppTheme.prompt(color: AppTheme.gray600,fontSize: 9,),),
                    Text(Services().fnnum(totalTankWeight,2),style: AppTheme.prompt(color: AppTheme.primary600,fontSize: 9),),
                    Text(' กก.',style: AppTheme.prompt(color: AppTheme.gray600,fontSize: 9),),
                    SizedBox(width: 5,),
                    Text('น้ำหนักขยะ+ถัง   ',style: AppTheme.prompt(color: AppTheme.gray600,fontSize: 9,),),
                    Text(Services().fnnum(totalTankWeight+totalWasteWeight,2),style: AppTheme.prompt(color: AppTheme.primary600,fontSize: 9),),
                    Text(' กก.',style: AppTheme.prompt(color: AppTheme.gray600,fontSize: 9),),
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
            const SizedBox(height: 80),
          ],
        ),
        // floatingActionButton: btnSelectButton(), //<<<<<<<< ปุ่มพิมพ์เอกสาร แต่เหมือนว่าให้ทางโรงเผาไปพิมพ์เอง ไม่ได้ให้แอพสั่งพิมพ์เลยปิดไว้ก่อน
        bottomNavigationBar: TesBottomBar(child: showBtnBottomNavigationBar()),
    );
  }

//-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------









  Widget _loadingBanner() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 16,
            height: 16,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }

  Future<void> getData() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      final transectionid = widget.parameters.id.toString();
      final res = await EmpSacnController().getData(transectionid, context);
      if (!mounted) return;
      setState(() => resultTransectionEMP = res);
      await subgetData();
    } catch (err) {
      appDebugLog('error4!!! getData(): $err');
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  int tankcarError = 0;

  Future<void> subgetData() async {
    try {
      final res = await HospTransctionCtrl().getData(context, widget.parameters);
      if (!mounted) return;
      if (res == null) {
        Navigator.of(context).pop();
        return;
      }
      totalTankWeight = 0;
      totalWasteWeight = 0;
      tankcarError = 0;
      final list = res['data'] as List<HospTransectionModel>;
      for (final item in list) {
        tankcarError += int.parse(item.tankcar);
        totalTankWeight += double.parse(item.tankweight);
        totalWasteWeight += double.parse(item.wasteweight);
      }
      setState(() => datas = list);
    } catch (onError) {
      appDebugLog('Error!!! getData(): $onError');
    }
  }


  Widget dataTableWeight() {
    if (datas.isEmpty) {
      return const SizedBox.shrink();
    }
    double fontSize = 13;
    double fontSizeData = 11;

    return DataTable(
      headingRowHeight: 40,
      dataRowMinHeight: 30,
      dataRowMaxHeight: 30,
      columnSpacing: 10.0,
      columns: [
        DataColumn(
            label: Text(
              'ถังขึ้นรถ  #',
              style: GoogleFonts.prompt(
                fontSize: fontSize,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'คิวอาร์โค้ด',
              style: GoogleFonts.prompt(
                fontSize: fontSize,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง',
              style: GoogleFonts.prompt(
                fontSize: fontSize,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ขยะ',
              style: GoogleFonts.prompt(
                fontSize: fontSize,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
            ),
            numeric: false,
            tooltip: ''),
        DataColumn(
            label: Text(
              'นน.ถัง+ขยะ',
              // 'นน.ถัง+ขยะ    ถังขึ้นรถ',
              style: GoogleFonts.prompt(
                fontSize: fontSize,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary600,
              ),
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
                        SizedBox(width: 14,child: Text( data.seq,style:AppTheme.prompt(fontSize: fontSizeData),textAlign: TextAlign.right,),),
                      ],
                    ), onTap: () {
                  appDebugLog('Selected ${data.seq}');
                }),
                DataCell(
                    Text(
                      data.qrcode,
                      style:
                          AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.qrcode}');
                }),
                DataCell(
                    Text(
                      data.tankweight,
                      style:
                          AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.tankweight}');
                }),
                DataCell(
                    Text(
                      data.wasteweight,
                      style:
                          AppTheme.prompt(fontSize: fontSizeData),
                      textAlign: TextAlign.center,
                    ), onTap: () {
                  appDebugLog('Selected ${data.wasteweight}');
                }),
                DataCell(
                  txtTankwasteweight(data,fontSizeData),
                  // Text(data.tankwasteweight,style:TextStyle(fontSize: fontSizeData),textAlign: TextAlign.left,),
                onTap: () {
                  appDebugLog('Selected ${data.tankwasteweight}');
                }),
              ],
            ),
          )
          .toList(),
    );
  }



  Widget txtTankwasteweight(HospTransectionModel data,fontSizeData){
    if(int.parse(data.tankcar)>0){
      return Text('${data.tankwasteweight} *',style:AppTheme.prompt(fontSize: fontSizeData),textAlign: TextAlign.left,);
    } else {
      return Text(data.tankwasteweight,style:AppTheme.prompt(fontSize: fontSizeData),textAlign: TextAlign.left,);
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
              icon: Icon(Icons.local_shipping, color: AppTheme.primary600, size: 25),
              onPressed: () { },
            ),
          );
  }


  Widget btnSignFactory() {
    return TesGradientActionButton(
      height: 52,
      label: 'ลายเซ็นต์',
      subtitle: 'จนท.โรงงานกำจัดมูลฝอย',
      gradientColors: const [
        Color(0xFFF59E0B),
        Color(0xFFFBBF24),
      ],
      onPressed: () {
        if (tankcarError > 0) {
          Services().alertOK(
            context,
            'ถังศูนย์กำจัด!!!',
            'จำนวนถังลงศูนย์ไม่ครบ ($tankcarError ถัง)!!!',
          );
          return;
        }

        final materialPageRoute = MaterialPageRoute<void>(
          builder: (BuildContext context) => SignaturePage(
            parameters: widget.parameters,
            signatueType: 'fac',
            resultTransectionEMP: widget.resultTransectionEMP,
          ),
        );
        Navigator.of(context).push(materialPageRoute).then((Object? value) {
          if (value != 'OK') {
            if (!mounted) return;
            Navigator.of(context).pop('OK');
          }
        });
      },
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
  









}
