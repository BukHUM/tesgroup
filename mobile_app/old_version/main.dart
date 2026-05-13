
import 'package:flutter/material.dart';
//import 'package:flutterapp/bluetooth/MainPage.dart';
//import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
//import 'package:flutterapp/documents/doc011.page.dart';
import 'package:flutterapp/login/login.dart';

void main() {
  runApp(MyApp());
}

class MyApp extends StatelessWidget {
  @override
  Widget build(BuildContext context) {

    return MaterialApp(theme: ThemeData(primarySwatch: Colors.green),
      title: 'T.E.S. Application',
      home: Login(),
      //home: BluetoothMyPage(),
      //home: BlueToothPage(),
    );
  }

}


// Method


