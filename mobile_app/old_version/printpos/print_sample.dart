// import 'dart:convert';
import 'dart:typed_data';
// import 'package:charset_converter/charset_converter.dart';
import 'package:flutter/material.dart' hide Image;
import 'package:esc_pos_bluetooth/esc_pos_bluetooth.dart';
import 'package:esc_pos_utils/esc_pos_utils.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bluetooth_basic/flutter_bluetooth_basic.dart';
import 'dart:io' show Platform;

import 'package:flutterapp/utils/services.dart';
import 'package:image/image.dart';

class Print extends StatefulWidget {
  final List<Map<String, dynamic>> data;
  Print(this.data);
  @override
  _PrintState createState() => _PrintState();
}

class _PrintState extends State<Print> {

  PrinterBluetoothManager _printerManager = PrinterBluetoothManager();
  List<PrinterBluetooth> _devices = [];
  String _devicesMsg;
  BluetoothManager bluetoothManager = BluetoothManager.instance;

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

  void initPrinter() {
    _printerManager.startScan(Duration(seconds: 2));
    _printerManager.scanResults.listen((val) {
      if (!mounted) return;
      setState(() => _devices = val);
      if (_devices.isEmpty) setState(() => _devicesMsg = 'No Devices');
    });
  }

  Future<void> _startPrint(PrinterBluetooth printer) async {
    _printerManager.selectPrinter(printer);
    final result = await _printerManager.printTicket(await _ticket(PaperSize.mm58));
    showDialog(
      context: context,
      builder: (_) => AlertDialog(
        content: Text(result.msg),
      ),
    );
  }

  Future<Ticket> _ticket(PaperSize paper) async {
    final ticket = Ticket(paper);
    // int total = 0;

    // // Image assets
    // final ByteData data = await rootBundle.load('images/store.png');
    // final Uint8List bytes = data.buffer.asUint8List();
    // final Image image = decodeImage(bytes);
    // ticket.image(image);
    // ticket.text(
    //   'TOKO KU',
    //   styles: PosStyles(align: PosAlign.center,height: PosTextSize.size2,width: PosTextSize.size2),
    //   linesAfter: 1,
    // );

    // for (var i = 0; i < widget.data.length; i++) {
    //   total += widget.data[i]['total_price'];
    //   ticket.text(widget.data[i]['title']);
    //   ticket.row([
    //     PosColumn(
    //         text: '${widget.data[i]['price']} x ${widget.data[i]['qty']}',
    //         width: 6),
    //     PosColumn(text: 'Rp ${widget.data[i]['total_price']}', width: 6),
    //   ]);
    // }
    
    // ticket.feed(1);
    // ticket.row([
    //   PosColumn(text: 'Total', width: 6, styles: PosStyles(bold: true)),
    //   PosColumn(text: 'Rp $total', width: 6, styles: PosStyles(bold: true)),
    // ]);
    // ticket.feed(2);
    // ticket.text('Thank You',styles: PosStyles(align: PosAlign.center, bold: true));
    // ticket.cut();


    // ticket.reset();
    // ticket.setGlobalCodeTable(PosCodeTable.thai_2);
    // ticket.setGlobalFont(PosFontType.fontA);
    // // ticket.setStyles(PosStyles(height: ));



    // List<int> dd = List();
    // for (var i = 32; i < 252; i++) {
    //   dd.add(i);
    // }
    // ticket.textEncoded(Uint8List.fromList(dd));
    // ticket.feed(1);

    // for (var i = 32; i < 127; i++) {
    //   dd.add(i);
    // }
    // ticket.rawBytes(dd);
    // ticket.feed(1);
    // dd = List();
    // for (var i = 161; i < 252; i++) {
    //   dd.add(i);
    // }
    // ticket.rawBytes(dd);



    // String aaa = "helloกกก";
    // print(aaa.codeUnits);
    // ticket.rawBytes(aaa.codeUnits);


    // List<int> d1 = Services().toRawByte("สวัสดี");
    // print(d1);

    // ticket.printCodeTable();
    // ticket.text("TESก",styles: PosStyles(codeTable: PosCodeTable.thai_2,fontType: PosFontType.fontA, width: PosTextSize.size1, height: PosTextSize.size1));
    // ticket.feed(1);

    //ticket.text('ทดสอบ',styles: PosStyles(align: PosAlign.center, codeTable: PosCodeTable.));

    // String aaa = " ก ๐๑๒๓๔๕๖๗๘๙๚๛";
    // print(aaa.codeUnits);
    



    // List<int> d1 = Services().toRawByte("สวัสดี");
    // print(d1);
    // ticket.rawBytes(d1);
    // ticket.feed(2);












    ticket.reset();
    ticket.setGlobalCodeTable(PosCodeTable.thai_1);
    ticket.setGlobalFont(PosFontType.fontA);


    final Services sv = Services();
    // List<int> txt = List();
    Uint8List txt;

    final ByteData data = await rootBundle.load('images/HEAD_TES03.jpg');
    final Uint8List bytes = data.buffer.asUint8List();
    final Image image = decodeImage(bytes);
    ticket.image(image);

    // txt = sv.toRawByte("THAI ENVIRONMENT SYSTEM GROUPก");
    
    txt = sv.toUint8List("THAI ENVIRONMENT SYSTEM GROUP"); 
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));

    txt = sv.toUint8List("คลินิกไตเทียมบุรีรัมย์เวชกรรมเฉพาะทางอายุรศาสตร์โรคไต (บริษัท อีออนเมด จำกัด)");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));

    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("วันที่บันทึก:"), width: 5),
      PosColumn(textEncoded: sv.toUint8List("25/09/2563"), width: 7),
    ]);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("เลขที่บันทึก:"), width: 5),
      PosColumn(textEncoded: sv.toUint8List("000000009"), width: 7),
    ]);

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("ทะเบียนรถ:"), width: 5),
      PosColumn(textEncoded: sv.toUint8List("80-80321"), width: 7),
    ]);

    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    txt = sv.toUint8List("พนักงานขับรถ:");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List("นายจักรพันธุ์ เพชรรัตนานนท์");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));

    // ticket.feed(1);
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    txt = sv.toUint8List("พนักงานเก็บขน:");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List("1.นายจักรพันธุ์ เพชรรัตนานนท์");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List("2.นายจักรพันธุ์ เพชรรัตนานนท์");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    txt = sv.toUint8List("3.นายจักรพันธุ์ เพชรรัตนานนท์");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.left));
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    ticket.feed(1);
    txt = sv.toUint8List("รายการเก็บขน");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center, width: PosTextSize.size2));
    var col = [2,6,4];
    
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("# "), width: col[0], styles: PosStyles(align: PosAlign.right)),
      PosColumn(textEncoded: sv.toUint8List("คิวอาร์โค้ด"), styles: PosStyles(align: PosAlign.left), width: col[1]),
      PosColumn(textEncoded: sv.toUint8List("นน.มูลฝอย"), styles: PosStyles(align: PosAlign.right), width: col[2]),
    ]);
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("1. "), width: col[0], styles: PosStyles(align: PosAlign.right)),
      PosColumn(textEncoded: sv.toUint8List("01-0000009"), styles: PosStyles(align: PosAlign.left), width: col[1]),
      PosColumn(textEncoded: sv.toUint8List("999.99"), styles: PosStyles(align: PosAlign.right), width: col[2]),
    ]);
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("2. "), width: col[0], styles: PosStyles(align: PosAlign.right)),
      PosColumn(textEncoded: sv.toUint8List("01-0000235"), styles: PosStyles(align: PosAlign.left), width: col[1]),
      PosColumn(textEncoded: sv.toUint8List("555.55"), styles: PosStyles(align: PosAlign.right), width: col[2]),
    ]);
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("999. "), width: col[0], styles: PosStyles(align: PosAlign.right)),
      PosColumn(textEncoded: sv.toUint8List("01-0000789"), styles: PosStyles(align: PosAlign.left), width: col[1]),
      PosColumn(textEncoded: sv.toUint8List("888.88"), styles: PosStyles(align: PosAlign.right), width: col[2]),
    ]);
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("รวมน้ำหนักมูลฝอย"), styles: PosStyles(align: PosAlign.left), width: 6),
      PosColumn(textEncoded: sv.toUint8List("9,999.99"), styles: PosStyles(align: PosAlign.right), width: 6),
    ]);
    ticket.row([
      PosColumn(textEncoded: sv.toUint8List("รวมน้ำหนักถัง+มูลฝอย"), styles: PosStyles(align: PosAlign.left), width: 6),
      PosColumn(textEncoded: sv.toUint8List("9,999.99"), styles: PosStyles(align: PosAlign.right), width: 6),
    ]);
    ticket.text("================================",styles: PosStyles(align: PosAlign.center));
    

    ticket.feed(1);
    txt = sv.toUint8List("พนักงานขับรถ");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.image(image);
    txt = sv.toUint8List("นายจักรพันธุ์ เพชรรัตนานนท์");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));
    
    ticket.feed(1);
    txt = sv.toUint8List("เจ้าหน้าที่โรงพยาบาล");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.image(image);
    txt = sv.toUint8List("นายจักรพันธุ์ เพชรรัตนานนท์");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.text("--------------------------------",styles: PosStyles(align: PosAlign.center));

    ticket.feed(1);
    txt = sv.toUint8List("ศูนย์กำจัดมูลฝอย");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    txt = sv.toUint8List("ศูนย์บริการกำจัดมูลฝอยติดเชื้อเทศบาลนครอุดรธานี");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));
    ticket.feed(1);
    ticket.qrcode("http://tesgroup.dyndns-ip.com:8010/eqmPDF/docA5/?doc=doc011,doc012&no=29");
    txt = sv.toUint8List("(คิวอาร์โค้ดสำหรับพิมพ์เอกสาร ตช.)");
    ticket.textEncoded(txt,styles: PosStyles(align: PosAlign.center));



    // ticket.row([
    //   PosColumn(textEncoded: sv.toUint8List("พนักงานขับรถ"), width: 5),
    //   PosColumn(textEncoded: sv.toUint8List("นายจักรพันธุ์ เพชรรัตนานนท์"), width: 7),
    // ]);

    // ticket.row([
    //   PosColumn(textEncoded: sv.toUint8List("พนักงานเก็บขน"), width: 5),
    //   PosColumn(textEncoded: sv.toUint8List("นายจักรพันธุ์ เพชรรัตนานนท์, นายจักรพันธุ์ เพชรรัตนานนท์, นายจักรพันธุ์ เพชรรัตนานนท์"), width: 7),
    // ]);






    ticket.feed(3);

    return ticket;
  }



  @override
  void dispose() {
    _printerManager.stopScan();
    super.dispose();
  }

}