// import 'package:connectivity/connectivity.dart';



// class ConnectivityServices {
//   var conn = new Connectivity();
//   // final String printerIP = '192.168.114.1';


//   Future<String> checkConnect(String printerIP) async{
//     String res='';
   
//     await conn.checkConnectivity().then((ConnectivityResult result){
//       appDebugLog('-----------------------------------------------------------');
//       appDebugLog('ConnectivityResult: ' + result.index.toString());
//       // //appDebugLog('ConnectivityResult.wifi: ' + ConnectivityResult.wifi.toString());
//       // switch (result) {
//       //   case ConnectivityResult.mobile: {res='cellular';} break;
//       //   case ConnectivityResult.wifi: {
//       //     res='wifi';
//       //     // conn.getWifiBSSID().then((value){appDebugLog('getWifiBSSID: ' + value);});
//       //     // conn.getWifiIP().then((value){appDebugLog('getWifiIP: ' + value);});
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
//         appDebugLog('-----------------------------------------------------------');
//         appDebugLog('getWifiIP: '+value);
//       if(printerIP!=value){res='';}
//       //appDebugLog('getWifiIP: ' + value);
//       });
//     }


//     return res;
//   }







// }
