import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_bluetooth_serial/flutter_bluetooth_serial.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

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
      appDebugLog('bluetooth: ${btSevices.stringData}');
      btSevices.stringData = '';
    }
    Future.delayed(const Duration(milliseconds: 250), detectInputDATAfromBluetooth);
    //appDebugLog('sec');
  }

  @override
  void dispose() {
    // Avoid memory leak (`setState` after dispose) and disconnect
    appDebugLog('dispose');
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
  //     //appDebugLog(state);
  //     // _bluetoothState = state;
  //   String _state = state.stringValue;
  //   appDebugLog(state);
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
  //     appDebugLog('readBluetooth() :  ' + onError.toString());
  //     result =false;
  //   });
  //   appDebugLog(result);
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
  //     appDebugLog('Connect -> selected ' + selectedDevice.address);
  //     // _startChat(context, selectedDevice);
  //   } else {
  //     appDebugLog('Connect -> no device selected');
  //   }
  // }

  Future<BluetoothDevice?> searchDeviceTES() async{
    BluetoothDevice? bt;
    bool blutoothIsAvailable = false;
    // appDebugLog('-------------------------------------------------');
    await FlutterBluetoothSerial.instance.isAvailable.then((value) {
      blutoothIsAvailable = value ?? false;
    });
    if(blutoothIsAvailable){
        await FlutterBluetoothSerial.instance.getBondedDevices()
        .then((dvc){
          // appDebugLog('BluetoothDevice Name:  ' + dvc[0].name);
          // bt = dvc[0];

          // appDebugLog('BluetoothDevice Length: ' + dvc.length.toString());
          for (int i=0;i<dvc.length;i++) {
            appDebugLog('BluetoothDevice Name:  ${dvc[i].name}');
            String? bluetoothName = dvc[i].name;
            if (bluetoothName == null) continue;
          if(bluetoothName == 'HC-05'){  //<<<<< BLUETOOTH-NAME
            appDebugLog('found : $bluetoothName');
            bt = dvc[i];
            //return bt;
            break;
          } else {
              if(bluetoothName.length>=Services().bluetoothName.length){
                String bluetoothName0 = bluetoothName.substring(0,Services().bluetoothName.length);
                //   // appDebugLog('++++++++++++++++++++++++++++++++++++++++++++++++++');
                //   // appDebugLog(_bluetoothName);
                if(bluetoothName0 == Services().bluetoothName){  //<<<<< BLUETOOTH-NAME
                  // appDebugLog('found : '+ bluetoothName);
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
    // appDebugLog('getInputFromBT(): isConnectedBluetooth=' + isConnectedBluetooth.toString() );
    if (isConnectedBluetooth){return;}
    searchDeviceTES()
    .then((server) async{
      if (server == null) return;
      try {
        BluetoothConnection.toAddress(server.address).then((conn) {
          appDebugLog('Connected to the device');
          connection = conn;
          appDebugLog(connection!.isConnected);
          isConnectedBluetooth = true;

          connection!.input!.listen(_onDataReceived).onDone(() {
            isConnectedBluetooth = false;
            appDebugLog('Bluetooth input stream closed.');
          });
        })
        //.timeout(Duration(seconds: 10))
        .catchError((error) {
          isConnectedBluetooth = false;
          appDebugLog(error);
          appDebugLog('listen: Cannot connect, exception occured');
          Services().alertOK(context, 'Blutooth!!!', 'การเชิ่อมต่อ บลูธูท ผิดพลาด!!!');
        }); 
      }
      catch (exception) {
          isConnectedBluetooth = false;
          appDebugLog('SearchDeviceTES: Cannot connect, exception occured');
          appDebugLog(exception.toString());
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
            //appDebugLog(stringData);
            listData = <int>[];
          }
        } else {
          listData.add(d);
        }
      }
    }
}


bool checkInputDATA(int data){
  //appDebugLog(data);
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
