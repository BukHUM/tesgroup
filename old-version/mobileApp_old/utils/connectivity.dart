// import 'package:connectivity/connectivity.dart';



// class ConnectivityServices {
//   var conn = new Connectivity();
//   // final String printerIP = '192.168.114.1';


//   Future<String> checkConnect(String printerIP) async{
//     String res='';
   
//     await conn.checkConnectivity().then((ConnectivityResult result){
//       print('-----------------------------------------------------------');
//       print('ConnectivityResult: ' + result.index.toString());
//       // //print('ConnectivityResult.wifi: ' + ConnectivityResult.wifi.toString());
//       // switch (result) {
//       //   case ConnectivityResult.mobile: {res='cellular';} break;
//       //   case ConnectivityResult.wifi: {
//       //     res='wifi';
//       //     // conn.getWifiBSSID().then((value){print('getWifiBSSID: ' + value);});
//       //     // conn.getWifiIP().then((value){print('getWifiIP: ' + value);});
//       //     } break;
//       //   case ConnectivityResult.none: {res='non';} break;
//       //   default: {res='Cellular';} break;
//       // }
//       res='non';      
//       if(result.index==1){res='cellular';}
//       if(result.index==0){res='wifi';}
//     });

//     if(res=='wifi'){
//       await conn.getWifiIP().then((value){
//         print('-----------------------------------------------------------');
//         print('getWifiIP: '+value);
//       if(printerIP!=value){res='';}
//       //print('getWifiIP: ' + value);
//       });
//     }


//     return res;
//   }







// }