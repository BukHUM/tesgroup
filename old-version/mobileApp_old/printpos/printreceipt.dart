
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart' hide Image;
import 'package:esc_pos_bluetooth/esc_pos_bluetooth.dart';
import 'package:esc_pos_utils/esc_pos_utils.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bluetooth_basic/flutter_bluetooth_basic.dart';
import 'package:flutterapp/utils/services.dart';
import 'dart:io' show Platform;
import 'package:image/image.dart';
import 'package:http/http.dart' as http;

class PrintReceipt extends StatefulWidget {
  final List<Map<String, dynamic>> data;
  PrintReceipt(this.data);
  @override
  _PrintState createState() => _PrintState();
}

class _PrintState extends State<PrintReceipt> {

  PrinterBluetoothManager _printerManager = PrinterBluetoothManager();
  List<PrinterBluetooth> _devices = [];
  String _devicesMsg;
  BluetoothManager bluetoothManager = BluetoothManager.instance;
  dynamic data;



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
    
    await _getData().then((value) {
      Services().loadingService(context).hide();
    });
  }

  Future<bool> _getData() async{
    bool succ = false;
    Services sv = Services();
    String hostA5 = '';
    await sv.getwwwAPI().then((value) {
      hostA5 = value + '/'+sv.eqmPDF+'/';
    });
    String url = hostA5 + "DocA5/?no="+widget.data[0]['docno']+"&doc=receipt";
    // print(url);
    try {
      var res = await http.get(url);
      await Future.delayed(const Duration(milliseconds: 250), (){
        sv.loadingService(context).hide().then((value) {
          fetchData(res.body,context);
          succ=true;
        });
      });
      // print(res.body);
    } catch (e) {
      sv.loadingService(context).hide().then((value) {
        sv.alertOK(context, 'เอกสารผิดพลาด!!!', 'เอกสารเกิดผิดพลาด !!!' + e.toString());
      });
    } 
    return succ; 
  }
  fetchData(String res,context){
    // print(res);
    data = jsonDecode(res); 
    // print(data['DETAIL_WEIGHT']);

    // doca5.clear();
    // for (var item in data) {
    //   DocA5URL tmp = new DocA5URL();
    //   tmp.url = item["URL"];
    //   tmp.doc = item["DOC"];
    //   setState(() {
    //     doca5.add(tmp);
    //   });      
    // }
  }  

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
    txt = sv.toUint8List(this.data['HOS_NAME']);
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    ticket.text("================================",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("วันที่บันทึก:"), width: 5,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List(this.data['DOC_DATE']), width: 7,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    ]);

    String docno = '000000000' + this.data['DOC_NO'];
    docno = docno.substring(docno.length-9,docno.length);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("เลขที่บันทึก:"), width: 5,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List(docno), width: 7,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    ]);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("ทะเบียนรถ:"), width: 5,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA)),
      PosColumn(textEncoded: sv.toUint8List(this.data['CAR_NO']), width: 7,styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    ]);

    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    txt = sv.toUint8List("พนักงานขับรถ:");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List(this.data['DRIVER_NAME']);
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));

    // ticket.feed(1);
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    txt = sv.toUint8List("พนักงานเก็บขน:");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    int wk = 0;
    if(this.data['WORKER2_NAME']!=""){
      wk++;
      txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER2_NAME']);
      ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    }
    if(this.data['WORKER3_NAME']!=""){
      wk++;
      txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER3_NAME']);
      ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    }
    if(this.data['WORKER4_NAME']!=""){
      wk++;
      txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER4_NAME']);
      ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    }
    if(this.data['WORKER5_NAME']!=""){
      wk++;
      txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER5_NAME']);
      ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    }
    if(this.data['WORKER6_NAME']!=""){
      wk++;
      txt = sv.toUint8List(wk.toString() + '.' + this.data['WORKER6_NAME']);
      ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    }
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
    var dtDTL = jsonDecode(this.data['DETAIL_WEIGHT']);
    // int i = 0;
    for (var item in dtDTL) {
        totalWaste += double.parse(item['WASTE_WEIGHT']);
        totalTank += double.parse(item['TANK_WEIGHT']);
        totalTankAndWaste += double.parse(item['TANK_WASTE_WEIGHT']);
        // if(i<2){
        // }
          ticket.row([
            PosColumn(textEncoded: sv.toUint8List(addSpace(item['SEQ'],3)+". "+item['QRCODE']+"  "+addSpace(sv.fnnum(item['TANK_WEIGHT'],2), 5) + "  "), width: 7, styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
            PosColumn(textEncoded: sv.toUint8List(addSpace(sv.fnnum(item['WASTE_WEIGHT'],2),6)+"    "+addSpace(sv.fnnum(item['TANK_WASTE_WEIGHT'],2), 6)), styles: PosStyles(align: PosAlign.right), width: 5),
          ]);
        // i++;
        // if(i==2){break;}
    }

    

    // ticket.row([
    //   PosColumn(textEncoded: sv.toUint8List("1. 01-0000235  " + addSpace("9.99", 5) + "  "), width: 7, styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    //   PosColumn(textEncoded: sv.toUint8List(addSpace("88.88", 6) + "    555.55"), styles: PosStyles(align: PosAlign.right), width: 5),
    // ]);
    // ticket.row([
    //   PosColumn(textEncoded: sv.toUint8List("999. 01-0000235  " + addSpace("88.88", 5) + "  "), width: 7, styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB)),
    //   PosColumn(textEncoded: sv.toUint8List(addSpace("88.88", 6) + "    555.55"), styles: PosStyles(align: PosAlign.right), width: 5),
    // ]);




    // ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    // ticket.row([
    //   PosColumn(textEncoded: sv.toUint8List("รวม"), styles: PosStyles(align: PosAlign.left,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA), width: 4),
    //   PosColumn(textEncoded: sv.toUint8List(
    //       addSpace(sv.fnnum(totalTank, 2),8) + " " +
    //       addSpace(sv.fnnum(totalWaste, 2),8) + "  " +
    //       addSpace(sv.fnnum(totalTankAndWaste, 2),8)
    //     )
    //   , styles: PosStyles(align: PosAlign.right,codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontB), width: 8),
    // ]);
    // ticket.text("================================",styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    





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
    
    final Uint8List bytesTES = base64Decode(this.data['BASE64TES']);
    final Image imageTES = copyResize(decodeImage(bytesTES), height: 80);
    final Uint8List bytesHOS = base64Decode(this.data['BASE64HOS']);
    final Image imageHOS = copyResize(decodeImage(bytesHOS), height: 80); 
    
    ticket.feed(1);
    txt = sv.toUint8List("พนักงานขับรถ");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center,codeTable: PosCodeTable.thai_1,fontType: PosFontType.fontA));
    ticket.image(imageTES);
    txt = sv.toUint8List(this.data['TES_EMP_NAME']);
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    
    ticket.feed(1);
    txt = sv.toUint8List("เจ้าหน้าที่โรงพยาบาล");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.image(imageHOS);
    txt = sv.toUint8List(this.data['HOS_EMP_NAME']);
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    ticket.feed(1);
    txt = sv.toUint8List("ศูนย์กำจัดมูลฝอย");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    txt = sv.toUint8List(this.data['FAC_NAME']);
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.feed(1);
    // ticket.qrcode("http://tesgroup.dyndns-ip.com:8010/eqmPDF/docA5/?doc=doc011,doc012&no=29");
    ticket.qrcode(this.data['QR_LINK']);
    
    txt = sv.toUint8List("(คิวอาร์โค้ดสำหรับพิมพ์เอกสาร ตช.)");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));


    // ticket.feed(2);
    ticket.cut();
    sv.loadingService(context).hide();
    return ticket;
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