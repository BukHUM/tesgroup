// import 'dart:convert';
// import 'package:flutter/material.dart';
// import 'package:flutterapp/login/login.dart';
// import 'package:flutterapp/utils/services.dart';
// import 'package:flutterapp/utils/models/model.teansection.dart';

// class Home extends StatefulWidget {
//   @override
//   _HomeState createState() => _HomeState();
// }

// class _HomeState extends State<Home> {
//   //
//   String test = 'test';
  
//   @override
//   void initState() {
//     super.initState();
//     setState(() {
//       test = '123';
//       fetchPostView();
//     });
//   }

//   Widget myButtonSignOut() {
//     return IconButton(
//       icon: Icon(Icons.exit_to_app),
//       tooltip: 'ออกจากระบบ',
//       onPressed: () {
//         MaterialPageRoute materialPageRoute =
//             MaterialPageRoute(builder: (BuildContext context) => Login());
//         //Navigator.of(context).push(materialPageRoute); เร้าท์นี้จะทำให้มีปุ่ม backButton
//         Navigator.of(context).pushAndRemoveUntil(
//             materialPageRoute, (Route<dynamic> route) => false);
//         //Navigator.of(context).pop();
//       },
//     );
//   }





//   List<TransectionModel> transections = [];
//   TextStyle textStyle1 = TextStyle(fontSize: 10.0);
//   TextStyle textStyle2 = TextStyle(fontSize: 9.0, color: Colors.grey.shade400);
//   TextStyle textStyle3 = TextStyle(fontSize: 14.0, color: Colors.green);
//   TextStyle textStyle4 = TextStyle(fontSize: 9.0);

//   Future fetchPostView() async {
//     Services sv = Services();
//     List<TransectionModel> _transections = [];
//     var param = {"where": "5", "txt": "2020/05/04", "uname": "123"};
//     var response = await sv.postData(param);
//     if (response.statusCode == 200) {
//       //appDebugLog(response.body);
//       var map = json.decode(response.body);
//       for (var item in map) {
//         _transections.add(TransectionModel.fromJson(item));
//       }
//       setState(() {
//         transections = _transections;
//       });

//       // String ordid = '000000000000000' + transections[i].ordId;
//       // const int length = 11;
//       // int start = ordid.length - length;
//       // ordid = ordid.substring(start, length + start);
//     }
//   }





//   //-----------------------------------------------------------------
//   @override
//   Widget build(BuildContext context) {
//     return Scaffold(
//         appBar: AppBar(
//           //backgroundColor: Colors.green,
//           title:  Text(test),
//           actions: <Widget>[myButtonSignOut()],
//         ),
//         body: ListView(
//           children: 
//             transections.map((d){
//               return 
//               Card(child: 
//                 ListTile(
//                   title: Text(d.hospitalName,style: textStyle3,),
//                   subtitle: Text('วันที่: ' + d.ordDate + '  #' + d.ordId,style: textStyle4,),
//                   trailing: Text('Enter'),
//                 ),
//               );
//             }).toList(),          
//         ));
//   }
// }
