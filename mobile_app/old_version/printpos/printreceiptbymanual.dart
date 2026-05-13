
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart' hide Image;
import 'package:esc_pos_bluetooth/esc_pos_bluetooth.dart';
import 'package:esc_pos_utils/esc_pos_utils.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bluetooth_basic/flutter_bluetooth_basic.dart';
import 'package:flutterapp/manual/manual.model.dart';
import 'package:flutterapp/utils/services.dart';
import 'dart:io' show Platform;
import 'package:image/image.dart';
// import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';

class PrintReceiptByManual extends StatefulWidget {
  final String hosID;
  PrintReceiptByManual(this.hosID);
  @override
  _PrintMNState createState() => _PrintMNState();
}

class _PrintMNState extends State<PrintReceiptByManual> {

  PrinterBluetoothManager _printerManager = PrinterBluetoothManager();
  List<PrinterBluetooth> _devices = [];
  String _devicesMsg;
  BluetoothManager bluetoothManager = BluetoothManager.instance;

  String hosName = '';
  List<Map<String, String>> data;
  List<ManualQrCodeModel> qrCODE = List();       


  @override
  void initState() {
    if (Platform.isAndroid) {
      bluetoothManager.state.listen((val) {
        print('state = $val');
        if (!mounted) return;
        if (val == 12) {
          print('on');
          initPrinter();
        } else if (val == 10) {
          print('off');
          setState(() => _devicesMsg = 'Bluetooth Disconnect!');
        }
      });
    } else {
      initPrinter();
    }

    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Print'),
      ),
      body: _devices.isEmpty
          ? Center(child: Text(_devicesMsg ?? ''))
          : ListView.builder(
              itemCount: _devices.length,
              itemBuilder: (c, i) {
                return ListTile(
                  leading: Icon(Icons.print),
                  title: Text(_devices[i].name),
                  subtitle: Text(_devices[i].address),
                  onTap: () {
                    _startPrint(_devices[i]);
                  },
                );
              },
            ),
    );
  }

  void initPrinter() async {
    Services().loadingService(context).show();
    _printerManager.startScan(Duration(seconds: 2));
    _printerManager.scanResults.listen((val) {
      if (!mounted) return;
      setState(() => _devices = val);
      if (_devices.isEmpty) setState(() => _devicesMsg = 'No Devices');
    });
    
    new Future.delayed(const Duration(milliseconds: 2000),(){
        _getData().then((value) {
          Services().loadingService(context).hide();
        });
    });
  }

  Future<bool> _getData() async{
    bool succ = false;
    await getHosDATA();
    succ = true;
    return succ;
  }

  Future<List<ManualAllPOSModel>> getHosDATA() async{
    List<ManualAllPOSModel> dt = List();
    // Services().setGlobalVariable(Services().keyManualAddQRCODE,"[]").then((value){}); // CLEAR
    await Services().getGlobalVariable(Services().keyAllPOS).then((value){
      print(value);
      var d = json.decode(value);
      dt =  ManualAllPOSModel().toMyLIST(d, null);
      dt.forEach((x) { 
        if(x.type=='hos'){
          if(x.id==widget.hosID){
            hosName = x.name;
            return dt;
          }
        }
      });
      // print(dt.length);
      return dt;
    });
    return dt;
  }

  // fetchData(String res,context){
  //   // print(res);
  //   data = jsonDecode(res); 
  //   // print(data['DETAIL_WEIGHT']);

  //   // doca5.clear();
  //   // for (var item in data) {
  //   //   DocA5URL tmp = new DocA5URL();
  //   //   tmp.url = item["URL"];
  //   //   tmp.doc = item["DOC"];
  //   //   setState(() {
  //   //     doca5.add(tmp);
  //   //   });      
  //   // }
  // }  

  Future<void> _startPrint(PrinterBluetooth printer) async {
    await Future.delayed(const Duration(milliseconds: 1000), () async{
      _printerManager.selectPrinter(printer);
      final result = await _printerManager.printTicket(await _ticket(PaperSize.mm58));
      Services().alertOK(context, 'พิมพ์เอกสาร', result.msg).then((value){
        Navigator.of(context).pop();
      });
    });
  }

  Future<Ticket> _ticket(PaperSize paper) async {
    final ticket = Ticket(paper);
    final Services sv = Services();
    sv.loadingService(context).show();

    // ticket.reset();
    // ticket.setGlobalCodeTable(PosCodeTable.thai_1);
    // ticket.setGlobalFont(PosFontType.fontA);

    String _docDATE =  DateFormat('dd/MM/yyyy HH:mm:ss').format(DateTime.now()).toString();

    // List<int> txt = List();
    Uint8List txt;

    final ByteData data = await rootBundle.load('images/HEAD_TES03.jpg');
    final Uint8List bytes = data.buffer.asUint8List();
    final Image image = decodeImage(bytes);
    ticket.image(image);
    txt = sv.toUint8List(sv.companyShotName); 
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    ticket.feed(1);

    ticket.text("================================",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    txt = sv.toUint8List(hosName);
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    ticket.text("================================",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));

    ticket.feed(1);
    txt = sv.toUint8List("ใบบันทึกน้ำหนัก(อ้างอิงชั่วคราว)");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    ticket.feed(1);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("วันที่บันทึก:"), width: 5,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List(_docDATE), width: 7,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    ]);

    String docno = 'XXXXXXXXX';
    docno = docno.substring(docno.length-9,docno.length);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("เลขที่บันทึก:"), width: 5,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List(docno), width: 7,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    ]);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("ทะเบียนรถ:"), width: 5,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List(""), width: 7,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    ]);

    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    txt = sv.toUint8List("พนักงานขับรถ:");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // txt = sv.toUint8List(this.data['DRIVER_NAME']);
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));

    // ticket.feed(1);
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    txt = sv.toUint8List("พนักงานเก็บขน:");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));

    txt = sv.toUint8List("1.");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List("2.");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List("3.");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // int wk = 0;
    // if(this.data['WORKER2_NAME']!=""){
    //   wk++;
    //   txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER2_NAME']);
    //   ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // }
    // if(this.data['WORKER3_NAME']!=""){
    //   wk++;
    //   txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER3_NAME']);
    //   ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // }
    // if(this.data['WORKER4_NAME']!=""){
    //   wk++;
    //   txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER4_NAME']);
    //   ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // }
    // if(this.data['WORKER5_NAME']!=""){
    //   wk++;
    //   txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER5_NAME']);
    //   ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // }
    // if(this.data['WORKER6_NAME']!=""){
    //   wk++;
    //   txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER6_NAME']);
    //   ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    // }
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    ticket.feed(1);
    txt = sv.toUint8List("รายการเก็บขน");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center, width: PosTextSize.size2));
    
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("# คิวอาร์โค้ด"), width: 5, styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List("ถัง  มูลฝอย    รวม"), styles: PosStyles(align: PosAlign.right), width: 7),
    ]);
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    double totalWaste = 0.00;
    double totalTank = 0.00;
    double totalTankAndWaste = 0.00;
    var dtDTL;
    await Services().getGlobalVariable(Services().keyManualAddQRCODE).then((value) {
      print(value);
      dtDTL = jsonDecode(value);
    });

    await getAllQrCodeLocalStorage().then((value) {
      qrCODE.addAll(value);
    });    

    int i = 1;
    for (var item in dtDTL) {
        // d.no=datas.length.toString();
        // d.tp=dataType;
        // d.id=dataid;
        // d.qid=qrid;
        // d.wg=weight;

// print(item['tp']);
// print(item['dataid']);

        if(item['tp']=='hos'){
          if(item['id']==widget.hosID){
            String qrcode = getQrCodeInLocalStorage(item['qid']);
            String tankWeight = getTankWeightInLocalStorage(item['qid']);
            String wasteWeight = Services().fnnum(double.parse(item['wg'])-double.parse(tankWeight),2);
            double tankAndWaste = double.parse(wasteWeight)+double.parse(tankWeight);
            totalTank += double.parse(tankWeight);
            totalWaste += double.parse(wasteWeight);
            totalTankAndWaste += tankAndWaste;
            // if(i<2){
            // }
              ticket.row([
                PosColumn(textEncoded: sv.toUint8List(addSpace(i.toString(),3)+". "+qrcode+"  "+addSpace(sv.fnnum(tankWeight,2), 5) + "  "), width: 7, styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
                PosColumn(textEncoded: sv.toUint8List(addSpace(sv.fnnum((wasteWeight),2),6)+"    "+addSpace(sv.fnnum(tankAndWaste,2), 6)), styles: PosStyles(align: PosAlign.right), width: 5),
              ]);
            i++;
            // if(i==2){break;}
          }
        }
    }

   
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("รวมน้ำหนักถัง"), styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 6),
      PosColumn(textEncoded: sv.toUint8List(sv.fnnum(totalTank, 2)), styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 6),
    ]);
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("รวมน้ำหนักมูลฝอย"), styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 6),
      PosColumn(textEncoded: sv.toUint8List(sv.fnnum(totalWaste, 2)), styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 6),
    ]);
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("รวมน้ำหนักถัง+มูลฝอย"), styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 6),
      PosColumn(textEncoded: sv.toUint8List(sv.fnnum(totalTankAndWaste, 2)), styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 6),
    ]);
    ticket.text("================================",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));


    ticket.feed(1);
    txt = sv.toUint8List("*หมายเหตุ. เอกสารฉบับนี้ใช้ในกรณีระบบอินเตอร์เน็ตขัดข้อง และจะนำเอกสารฉบับจริงให้เจ้าหน้าที่ในการเก็บขนครั้งต่อไป.");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));    
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));


    ticket.feed(1);
    txt = sv.toUint8List("สิ้นสุดรายการ");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));    
    
    // final Uint8List bytesTES = base64Decode("");
    // final Image imageTES = copyResize(decodeImage(bytesTES), height: 80);
    // final Uint8List bytesHOS = base64Decode("");
    // final Image imageHOS = copyResize(decodeImage(bytesHOS), height: 80); 
    
    // ticket.feed(1);
    // txt = sv.toUint8List("พนักงานขับรถ");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    // ticket.image(imageTES);
    // txt = sv.toUint8List("");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    // ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    
    // ticket.feed(1);
    // txt = sv.toUint8List("เจ้าหน้าที่โรงพยาบาล");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    // ticket.image(imageHOS);
    // txt = sv.toUint8List("");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    // ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    // ticket.feed(1);
    // txt = sv.toUint8List("ศูนย์กำจัดมูลฝอย");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    // txt = sv.toUint8List("");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    // ticket.feed(1);
    // // ticket.qrcode("http://tesgroup.dyndns-ip.com:8010/eqmPDF/docA5/?doc=doc011,doc012&no=29");
    // ticket.qrcode(this.data['QR_LINK']);
    
    // txt = sv.toUint8List("(คิวอาร์โค้ดสำหรับพิมพ์เอกสาร ตช.)");
    // ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));


    // ticket.feed(2);
    ticket.cut();
    sv.loadingService(context).hide();
    return ticket;
  }



  Future<List<ManualQrCodeModel>> getAllQrCodeLocalStorage() async{
    List<ManualQrCodeModel> dt = List();
    String manualAddQRCODE = '';
    await Services().getGlobalVariable(Services().keyQRCODE).then((value) {
      manualAddQRCODE = value;
      // print(value);
      // print('-------2----------');      
      if(manualAddQRCODE!=''){
        var d = json.decode(manualAddQRCODE);
        dt = ManualQrCodeModel().toMyLIST(d, null);
      }
      // print(jsonEncode(dt));
      // print('-------2----------');
    });
    return dt;
  }

  String getQrCodeInLocalStorage(String qrid){
    String qrCode = '';
    if(qrid=="0"){
      qrCode="01-0000000";
    }else{
      qrCODE.forEach((d) { 
        if(d.id==qrid){qrCode=d.qrcode; return qrCode;}
      });
    }
    return qrCode;
  }

  String getTankWeightInLocalStorage(String qrid){
    String tankWeight = '0.00';
    qrCODE.forEach((d) { 
      if(d.id==qrid){
        tankWeight=Services().fnnum(d.tankweight.replaceAll("null", "0.00"), 2);
        return tankWeight;
      }
    });
    return tankWeight;
  }

  @override
  void dispose() {
    _printerManager.stopScan();
    super.dispose();
  }

  String addSpace(String v,int length){
    while (v.length < length) {
      v = " " + v;
    }
    return v;
  }

}