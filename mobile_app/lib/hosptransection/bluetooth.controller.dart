import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class BluetoothMyPage extends StatefulWidget {
  const BluetoothMyPage({super.key});

  @override
  State<BluetoothMyPage> createState() => _BluetoothMyPageState();
}

class _BluetoothMyPageState extends State<BluetoothMyPage> {
  BluetoothServices btSevices = BluetoothServices();

  @override
  void initState() {
    btSevices.initState(context);
    detectInputDATAfromBluetooth();
    super.initState();
  }
  
  detectInputDATAfromBluetooth(){
    if(btSevices.stringData!=''){
      print('bluetooth: ${btSevices.stringData}');
      btSevices.stringData = '';
    }
    Future.delayed(const Duration(milliseconds: 250), detectInputDATAfromBluetooth);
    //print('sec');
  }

  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    print('dispose');
      btSevices.connection?.dispose();
    super.dispose();
  }  




  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'Bluetooth',
      body: ListView(
        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
        children: <Widget>[
          FilledButton(
            onPressed: () => debugPrint(btSevices.stringData),
            child: const Text('Print Result'),
          ),
          const SizedBox(height: AppTheme.gapMd),
          OutlinedButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('DISCONNECT'),
          ),
        ],
      ),
    );
  }
}











class BluetoothServices {
  BluetoothConnection? connection;
  final List<int> codeBreak = [10 , 13];
  String stringData='';
  bool isConnectedBluetooth = false;


  initState(dynamic context) {
    getInputFromBT(context);
  }


  // Future<bool> checkState(context) async {
  //   bool result = false;
  //   await FlutterBluetoothSerial.instance.state.then((state) {
  //     //print(state);
  //     // _bluetoothState = state;
  //   String _state = state.stringValue;
  //   print(state);
  //   if(_state=='STATE_ON'){
  //     //getInputFromBT();
  //     result =true;
  //   } else {
  //   if(_state=='STATE_OFF'){
  //     Services().alertOK(context, 'Bluetooth!!!', 'กรุณาเปิดสัญญาณบลูธูท!!!');
  //     // Services().alertOK(context, 'Bluetooth!!!', 'กำลังเปิดสัญญาณบลูธูท ลองใหม่อีกครั้ง');
  //     // FlutterBluetoothSerial.instance.requestEnable();
  //     result =false;
  //   } else{
  //     Services().alertOK(context, 'Bluetooth Error!!!', 'สัญญาณบลูธูท!!! -> '+_state);
  //     result =false;
  //   }
  //   }
  //   }).catchError((onError){
  //     Services().alertOK(context, 'Bluetooth Error!!!', 'การเชิ่อมต่อเครื่องชั่งผิดพลาด!!!');
  //     print('readBluetooth() :  ' + onError.toString());
  //     result =false;
  //   });
  //   print(result);
  //   return result;
  // }


  // selectDevice(dynamic context) async {
  //   final BluetoothDevice selectedDevice =
  //     await Navigator.of(context).push(
  //       MaterialPageRoute(
  //         builder: (context) {
  //           return SelectBondedDevicePage(checkAvailability: false);
  //         },
  //       ),
  //     );

  //   if (selectedDevice != null) {
  //     print('Connect -> selected ' + selectedDevice.address);
  //     // _startChat(context, selectedDevice);
  //   } else {
  //     print('Connect -> no device selected');
  //   }
  // }

  Future<BluetoothDevice?> searchDeviceTES() async{
    BluetoothDevice? bt;
    bool blutoothIsAvailable = false;
    // print('-------------------------------------------------');
    await FlutterBluetoothSerial.instance.isAvailable.then((value) {
      blutoothIsAvailable = value ?? false;
    });
    if(blutoothIsAvailable){
        await FlutterBluetoothSerial.instance.getBondedDevices()
        .then((dvc){
          // print('BluetoothDevice Name:  ' + dvc[0].name);
          // bt = dvc[0];

          // print('BluetoothDevice Length: ' + dvc.length.toString());
          for (int i=0;i<dvc.length;i++) {
            print('BluetoothDevice Name:  ${dvc[i].name}');
            String? bluetoothName = dvc[i].name;
            if (bluetoothName == null) continue;
          if(bluetoothName == 'HC-05'){  //<<<<< BLUETOOTH-NAME
            print('found : $bluetoothName');
            bt = dvc[i];
            //return bt;
            break;
          } else {
              if(bluetoothName.length>=Services().bluetoothName.length){
                String bluetoothName0 = bluetoothName.substring(0,Services().bluetoothName.length);
                //   // print('++++++++++++++++++++++++++++++++++++++++++++++++++');
                //   // print(_bluetoothName);
                if(bluetoothName0 == Services().bluetoothName){  //<<<<< BLUETOOTH-NAME
                  // print('found : '+ bluetoothName);
                  bt = dvc[i];
                  //return bt;
                  break;
                }
              }
          }
          }
        });
    }
    return bt;
  }

  getInputFromBT(dynamic context) {
    // isConnectedBluetooth = true;
    // print('getInputFromBT(): isConnectedBluetooth=' + isConnectedBluetooth.toString() );
    if (isConnectedBluetooth){return;}
    searchDeviceTES()
    .then((server) async{
      if (server == null) return;
      try {
        BluetoothConnection.toAddress(server.address).then((conn) {
          print('Connected to the device');
          connection = conn;
          print(connection!.isConnected);
          isConnectedBluetooth = true;

          connection!.input!.listen(_onDataReceived).onDone(() {
            isConnectedBluetooth = false;
            print('Bluetooth input stream closed.');
          });
        })
        //.timeout(Duration(seconds: 10))
        .catchError((error) {
          isConnectedBluetooth = false;
          print(error);
          print('listen: Cannot connect, exception occured');
          Services().alertOK(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!');
        }); 
      }
      catch (exception) {
          isConnectedBluetooth = false;
          print('SearchDeviceTES: Cannot connect, exception occured');
          print(exception.toString());
          //Services().alertOK(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!');
      }
    });
  }

List<int> listData = <int>[];
void _onDataReceived(Uint8List data) {
    if(data.toString().trim()!=''){
      for(int i=0;i<data.length;i++){
        int d = data[i];
        if(checkInputDATA(d)){
          if(listData.isNotEmpty){
            stringData = ascii.decode(listData);
            //print(stringData);
            listData = <int>[];
          }
        } else {
          listData.add(d);
        }
      }
    }
}


bool checkInputDATA(int data){
  //print(data);
  bool result = false;
  for(int i=0;i<codeBreak.length;i++){
    if(data==codeBreak[i]){result=true;break;}
  }
  return result;
}







  closeBlutooth(){
    FlutterBluetoothSerial.instance.requestDisable();
  }

}

// class _Message {
//   int whom;
//   String text;

//   _Message(this.whom, this.text);
// }