import 'dart:convert';
// import 'dart:ffi';
import 'dart:typed_data';
import 'package:flushbar/flushbar.dart';
import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';
import 'package:progress_dialog/progress_dialog.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter/material.dart';

class Services {
  Services();
  final String appVersion = '1.21';
  //static const server = '192.168.1.159/wwwAPI';
  //final String host1 = 'http://localhost/wwwAPI/';
  
  // final String host1 = 'http://192.168.1.156:8010/wwwAPI/';
  // final String host2 = 'http://192.168.1.156:8010/wwwAPI/';

  final String host1 = 'http://192.168.1.9:8010/wwwAPI/';
  String host2  = 'http://tesgroup.dyndns-ip.com:8010/wwwAPI/';
  String hostA5 = 'http://tesgroup.dyndns-ip.com:8010/eqmPDF/';
  //final String host2 = 'http://3cd40c50aeab.ngrok.io/wwwAPI/';

  //final String hostZCom = 'http://www.tes-systems.co.th/EQM/assets/php/addhost/host.php?uname=thaienv.chanon';
  final String hostZCom = 'http://tes-systems.co.th/EQM/assets/php/addhost/tes.php?uname=thaienv.chanon';
  
  //http://d274d29c84dd.ngrok.io/wwwAPI/api/transection/test1
  
  final String keyLocalCheckIN = 'LocalCheckIN';
  final String keyCarID = 'LocalCarID';
  final String keyUserProfile = 'LocalUserProfile';
  final String keyToken = 'LocalToken';

  final String keyAllPOS = 'LocalAllPOS';
  final String keyQRCODE = 'LocalQRCODE';
  final String keyManualAddQRCODE = 'LocalManualAddQRCODE';
  final String keyAPI = 'LocalwwwAPI';

  final String dns = ':8010'; // '.dyndns-ip.com:8010';
  final String wwwAPI = 'wwwAPI';
  final String eqmPDF = 'eqmPDF';
  

  final String bluetoothName = 'TES-GROUP';

  final String companyName = 'บริษัท ไทยเอ็นไวรอนเม้นท์ ซีสเท็มส์ จำกัด';
  final String companyShotName = 'THAI ENVIRONMENT SYSTEM GROUP';



  // Printer TS300 Series WIFI  อย่าลืมตั้งค่า WIFI ในโทรศัพท์มือถือทุกเครื่องแบบ Static IP แล้ว fix ip: 192.168.114.2 ลงไปเลย
  // final String printerIP = '192.168.114.2';
  final String printerIP = '192.168.43.162';

  // false = Emulator ,  true = MobliePhone
  final bool runOnMobliePhone = true; //<<<<<<<<<<<<<<<<<<<<<<< Change MODE ตรงนี้นะครัช

  bool showLoading = true;

  String apiUrl = ''; //'http://www.tes-systems.co.th/EQM/assets/php/transection/select_where_new.php';
  //String apiUrl = 'http://www.tes-systems.co.th/EQM/assets/php/transection/select_where_new.php';

  Future<dynamic> getData(params,context,aaa) async {
    var msg;
    String host = host1;
    // String connBy = 'wifi';

    // if(runOnMobliePhone){
    //   // connBy='cellular';
    //   host = host2;
    // }

    // await getGlobalVariable(keyAPI).then((value) async {
    //   var arr = value.split(' ');
    //   var vdns = arr[1]+'';
    //   host = 'http://'+arr[0]+'';
    //   if(vdns=='dns'){
    //     host += dns;
    //   }else{
    //     host += '.ngrok.io';
    //   }
    //   host2 = host + '/wwwAPI/';
    //   hostA5 = host + '/eqmPDF/';
    //   if(vdns=='dns'){
    //     host2 = host +  dns + '/wwwAPI/';
    //     hostA5 = host +  dns + '/eqmPDF/';
    //   }      
    // });

    await getwwwAPI().then((value) {});

    host = host2;

    // print('host: ' + host);

    ProgressDialog pr; // = new ProgressDialog();
    pr = new ProgressDialog(context, type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    try {
    if(showLoading==true){await pr.show();}
    //await pr.show();    
    } catch (e) {
    }

        await getToken().then((token) async{
        //print(token);
        var res = await http.get(host + apiUrl, headers: <String, String>{
        //'Content-Type': 'application/x-www-form-urlencoded; charset=utf-8',
        'Authorization' : 'Bearer ' + token,
        });

        if(res.statusCode==200){
            // msg = {"statusCode":res.statusCode, "body": res.body.toString()};
            var body = json.decode(res.body.toString());
            if(body["appver"]==appVersion){
            msg = {"statusCode":res.statusCode, "body": res.body.toString()};
            } else{
            if(showLoading==true){pr.hide();}
            alertOK(context, 'อัพเดทเวอร์ชั่น!!!', 'โปรดอัพเดทเวอร์ชั่นแอพ '+ body["appver"] + '!!!');
            msg = {"statusCode":"AppVersion", "body": 'error!!! Status: ' + 'App Version error!!!'};
            }
        } else {
        msg = {"statusCode":res.statusCode, "body": 'error!!! Status: ' + res.statusCode.toString()};
        }
        }); // getToken()
    if(showLoading==true){pr.hide();}
    return msg;
  }
  
  Future<dynamic> postData(params,context,aaa) async {
    var msg;
    String host = host1;
    // String connBy = 'wifi';

    // if(runOnMobliePhone){
    //   // connBy='cellular';
    //   host = host2;
    // }

    // await getGlobalVariable(keyAPI).then((value) async {
    //   var arr = value.split(' ');
    //   var vdns = arr[1]+'';
    //   host = 'http://'+arr[0]+'';
    //   if(vdns=='dns'){
    //     host += dns;
    //   }else{
    //     host += '.ngrok.io';
    //   }
    //   host2 = host + '/wwwAPI/';
    //   hostA5 = host + '/eqmPDF/';
    //   if(vdns=='dns'){
    //     host2 = host +  dns + '/wwwAPI/';
    //     hostA5 = host +  dns + '/eqmPDF/';
    //   }      
    // });

    await getwwwAPI().then((value) {});

    host = host2;

    // print('host: ' + host);

    ProgressDialog pr; // = new ProgressDialog(context);
    pr = new ProgressDialog(context, type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    if(showLoading==true){await pr.show();}
        

        await getToken().then((token) async{
        //print(host + apiUrl);
        //print(params);
        var res = await http.post(host + apiUrl, headers: <String, String>{
        'Content-Type': 'application/x-www-form-urlencoded; charset=utf-8',
        'Authorization' : 'Bearer ' + token,
        },body: params);

        //print(res.body.toString());
        if(showLoading==true){pr.hide();}
        // pr.hide();
        if(res.statusCode==200){
            // msg = {"statusCode":res.statusCode, "body": res.body};
            var body = json.decode(res.body.toString());
            if(body["appver"]==appVersion){
            msg = {"statusCode":res.statusCode, "body": res.body.toString()};
            } else{
            // pr.hide();
            alertOK(context, 'อัพเดทเวอร์ชั่น!!!', 'โปรดอัพเดทเวอร์ชั่นแอพ '+ body["appver"] + '!!!');
            msg = {"statusCode":"AppVersion", "body": 'error!!! Status: ' + 'App Version error!!!'};
            }
        //print(msg);
        } else {
        msg = {"statusCode":res.statusCode, "body": 'error!!! Status: ' + res.statusCode.toString() + ' body: ' + res.body};
        //print(msg);
        }
        }); // getToken()

    if(showLoading==true){pr.hide();}
    return msg;
  }

  Future<bool> useHostFromZCom(context) async {
    bool succuss;
    var res;
    if(showLoading==true){
      ProgressDialog pr; // = new ProgressDialog();
      pr = new ProgressDialog(context, type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
      try {
      await pr.show();    
      } catch (e) {
      }
      res = await http.get(hostZCom);
      pr.hide();
    } else{
      res = await http.get(hostZCom);
    }
    // print(hostZCom);
    // print(res.body);
    if(res.statusCode==200){
        var body = json.decode(res.body.toString());
        String wwwAPI = body[0]["tes"];
        print(wwwAPI);
        setGlobalVariable(keyAPI, wwwAPI);

        succuss = true;
        // print(host2);
    } else {
        host2 = '';
        hostA5 = '';
        succuss = false;
        alertOK(context, "Error!!! z.com", 'error!!! Status: ' + res.statusCode.toString());
    }
    return succuss;
  }

  Future<String> getwwwAPI() async {
    String res = '';
    await getGlobalVariable(keyAPI).then((value) {
      res = value;
      res = res.replaceAll('tes', '');
      res = 'http://'+ 
            int.parse(res.substring(0,3)).toString()+'.'+
            int.parse(res.substring(3,6)).toString()+'.'+
            int.parse(res.substring(6,9)).toString()+'.'+
            int.parse(res.substring(9,12)).toString() + 
            dns;
      host2 = res  + '/$wwwAPI/';
      hostA5 = res + '/$eqmPDF/';      
    });
    // print('res: '+res);
    return res;
  }


  Future<bool> useHostFromZCom1111111111111(context) async {
    bool succuss;
    ProgressDialog pr; // = new ProgressDialog();
    pr = new ProgressDialog(context, type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
    try {
    await pr.show();    
    } catch (e) {
    }
    // print(hostZCom);
    var res = await http.get(hostZCom);
    pr.hide();
    // print(res.body);
    if(res.statusCode==200){
        var body = json.decode(res.body.toString());
        String wwwAPI = body[0]["hostname"];
        String ngRok = 'dns';
        if(wwwAPI.length!=wwwAPI.replaceAll('.ngrok.io', '').length){ngRok='no-dns';}
        wwwAPI = wwwAPI.replaceAll('.ngrok.io', '');
        wwwAPI = wwwAPI.replaceAll('http://', '');
        wwwAPI = wwwAPI.replaceAll(dns, '');
        wwwAPI += ' ' + ngRok;
        print(wwwAPI);
        setGlobalVariable(keyAPI, wwwAPI);

        if(ngRok=='dns'){
          host2  = body[0]["hostname"] + dns + '/$wwwAPI/';
          hostA5 = body[0]["hostname"] + dns + '/$eqmPDF/';
        }else{
          host2  = body[0]["hostname"] + '/$wwwAPI/';
          hostA5 = body[0]["hostname"] + '/$eqmPDF/';
        }

        succuss = true;
        // print(host2);
    } else {
        host2 = '';
        hostA5 = '';
        succuss = false;
        alertOK(context, "Error!!! z.com", 'error!!! Status: ' + res.statusCode.toString());
    }
    return succuss;
  }


  Future<dynamic> accessAuthToken(context) async{
    apiUrl = 'api/auth/getUserLogin';
    dynamic res;
    await getData(null,context,null).then((value) {
      // print('accessAuthToken: '+value.toString());
        if (value['statusCode'] == 200) {
          res = value;
        } else {
          res = null;
        }
    });
    return res;
  }



  Future<String> getToken() async{
    SharedPreferences prefsGet = await SharedPreferences.getInstance();
    String localToken = prefsGet.getString(keyToken) ?? '';
    //userProfile = '{"tes_token": "", "secret": ""}';
    if(localToken==''){return '';}
    var jsonToken = json.decode(localToken);
    String token = jsonToken['tes_token'].toString();
    String secret = jsonToken['secret'].toString();
    //print('token: '+token);
    String newToken = fnDeCryptToken(token,secret);
    //print('newToken: '+newToken);
    return newToken;
  }
  String fnDeCryptToken(String token,String secret){
    if(token==''){return '';}
    if(secret==''){return '';}
    
    final decode  = secret.substring(secret.length-6,secret.length); //secret.substring(secret.length-6,6);
    final int secret1 = int.parse(decode.substring(0,2))+10;
    final String tmp1 =  (int.parse(decode.substring(decode.length-3,decode.length)) /2).toString().replaceAll('.0', '');
    //print('secret1: '+secret1.toString());
    //print('tmp1: '+tmp1);
    final int secret2 = int.parse(tmp1) - secret1;
    //print('secret2: '+secret2.toString());
    final token2  = secret.substring(secret2,secret2+secret2);
    //print('token2: '+token2.toString());
    final token1  = token.substring(0, secret1);
    //print('token1: '+token1.toString());
    final token3  = token.substring(secret1+secret2, token.length);
    //print('token3: '+token3.toString());
    final restoken = token1 + token2 + token3;
    //print('restoken: '+restoken.toString());
    return restoken;
  }

  // Future<http.Response> postData1(params) async {
  //   //return await http.get('$apiUrl/post');
  //   //return await http.post('$apiUrl');
  //   return http.post(
  //     host + apiUrl,
  //     //apiUrl,
  //     // headers: <String, String>{
  //     //   'Content-Type': 'application/json; charset=UTF-8',
  //     // },
  //     body: params,
  //   );
  // }

  Future<bool> setGlobalVariable(String key,String value) async {
    SharedPreferences prefsSet = await SharedPreferences.getInstance();
    var res = await prefsSet.setString(key, value);
    return res;
  }
  Future<String> getGlobalVariable(String key) async {
    SharedPreferences prefsGet = await SharedPreferences.getInstance();
    var res = prefsGet.getString(key) ?? '';
    return res;
  } 

  Future<bool> alertYesNo(dynamic context,String title,String content) async {
    return (await showDialog(
          barrierDismissible: false,
          context: context,
          builder: (context) => new AlertDialog(
            title: new Text(title),
            content: new Text(content,style: TextStyle(fontSize: 13,color: Colors.black45),),
            actions: <Widget>[
              new FlatButton(
                onPressed: () => Navigator.of(context).pop(false),
                child: new Text('No',style: TextStyle(color: Colors.red),),
              ),
              new FlatButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: new Text('Yes'),
              ),
            ],
          ),
        )) ??
        false;
  }

  Future<bool> showDialogConfirm(dynamic context,String title,String content) async {
    bool result = false;
      await showDialog(
        barrierDismissible: false,
        context: context,
        builder: (context) => new AlertDialog(
          title: new Text(title),
          content: new Text(
            content,textAlign: TextAlign.center,
            style: TextStyle(color: Colors.black38),
          ),
          actions: <Widget>[
            new FlatButton(
              onPressed: () { Navigator.of(context).pop(true); result = false; },
              child: new Text('ยกเลิก',style: TextStyle(color: Colors.red),),
            ),
            new FlatButton(
              onPressed: () { Navigator.of(context).pop(true); result = true; },
              child: new Text('ยืนยัน'),
            ),
          ],
        ),
      );
      return result;
  }

  Future<String> showDialogEnterData(dynamic context,String title,String content) async {
    // bool result = false;
    TextEditingController editingEnterData = TextEditingController();
    editingEnterData.text = "";
      await showDialog(
        barrierDismissible: false,
        context: context,
        builder: (context) => new AlertDialog(
          title: new Text(title),
          content: new Column(
            mainAxisSize: MainAxisSize.min,
            children: [
            Text(
              content,textAlign: TextAlign.center,
              style: TextStyle(color: Colors.black38),
            ),
            TextField(
              controller: editingEnterData,
              decoration: new InputDecoration(labelText: ""),
              keyboardType: TextInputType.number,
              // inputFormatters: <TextInputFormatter>[FilteringTextInputFormatter.digitsOnly],              
            ),
            // Row(
            //   mainAxisAlignment: MainAxisAlignment.center,
            //   children: [
            //   new FlatButton(
            //     onPressed: () {editingEnterData.text=''; Navigator.of(context).pop(true);  },
            //     child: new Text('ยกเลิก',style: TextStyle(color: Colors.red),),
            //   ),
            //   new FlatButton(
            //     onPressed: () { Navigator.of(context).pop(true); },
            //     child: new Text('ยืนยัน'),
            //   ),              
            // ],)
          ],),
          actions: <Widget>[
            new FlatButton(
              onPressed: () {editingEnterData.text=''; Navigator.of(context).pop(true);  },
              child: new Text('ยกเลิก',style: TextStyle(color: Colors.red),),
            ),
            new FlatButton(
              onPressed: () { Navigator.of(context).pop(true); },
              child: new Text('ยืนยัน'),
            ),
          ],
        ),
      );
      return editingEnterData.text;
  }
  



  Future<bool> alertOK(dynamic context,String title,String content) async {
    loadingService(context).hide();
    return (await showDialog(
          barrierDismissible: false,
          context: context,
          builder: (context) => new AlertDialog(
            title: new Text(title),
            content: new Text(content,style: TextStyle(fontSize: 13,color: Colors.black45),textAlign: TextAlign.center,),
            actions: <Widget>[
              new FlatButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: new Text('OK'),
              ),
            ],
          ),
        )) ??
        false;
  }   

  Flushbar flushBarAlert(dynamic context,String _title,String _message,int _duration,bool _colorRED){
    Color _color = Colors.white;
    if(_colorRED==true){_color=Colors.red;}
    Flushbar fsh;
    fsh = new Flushbar(
      titleText: Text(_title,style: TextStyle(color: _color),),
      messageText: Text(_message,style: TextStyle(color: Colors.white60,fontSize: 12),),
      // title:  _title,
      // message:  _message,
      duration:  Duration(seconds: _duration),
      reverseAnimationCurve: Curves.decelerate,
      //forwardAnimationCurve: Curves.elasticOut,      
      isDismissible: true,
      mainButton: FlatButton(
        onPressed: () { fsh.dismiss(true); },
        child: Text(
          "ปิด",
          style: TextStyle(color: Colors.amber),
        ),
      ),      
    )..show(context);
    return fsh;
  }

  ProgressDialog loadingService(context){
    return ProgressDialog(context,type: ProgressDialogType.Normal, isDismissible: true, showLogs: true);
  }



  String fnnum(dynamic _number,int _decimal){
    String _format = "";
    _format = _decimal == 0 ? "#,##0" : _format;
    _format = _decimal == 1 ? "#,##0.0" : _format;
    _format = _decimal == 2 ? "#,##0.00" : _format;
    _format = _decimal == 3 ? "#,##0.000" : _format;
    _format = _decimal == 4 ? "#,##0.0000" : _format;
    var f = new NumberFormat(_format, "en_US");
    String result = f.format( double.parse(_number.toString())).toString();
    return result;
  }


  //Convert String to RawByte เพราะ CodeAscii ภาษาไทย ไม่ตรงกัน --------------------------------
  List<int> toRawByte(String txt){
    final String thaiUint8Code = "3585,3586,3587,3588,3589,3590,3591,3592,3593,3594,3595,3596,3597,3598,3599,3600,3601,3602,3603,3604,3605,3606,3607,3608,3609,3610,3611,3612,3613,3614,3615,3616,3617,3618,3619,3620,3621,3622,3623,3624,3625,3626,3627,3628,3629,3630,3631,3632,3633,3634,3635,3636,3637,3638,3639,3640,3641,3642,3647,3648,3649,3650,3651,3652,3653,3654,3655,3656,3657,3658,3659,3660,3661,3662,3663,3664,3665,3666,3667,3668,3669,3670,3671,3672,3673,3674,3675";
    final String thaiAsciiCode = "161,162,163,164,165,166,167,168,169,170,171,172,173,174,175,176,177,178,179,180,181,182,183,184,185,186,187,188,189,190,191,192,193,194,195,196,197,198,199,200,201,202,203,204,205,206,207,208,209,210,211,212,213,214,215,216,217,218,223,224,225,226,227,228,229,230,231,232,233,234,235,236,237,238,239,240,241,242,243,244,245,246,247,248,249,250,251";
    var arrThaiUint8Code = thaiUint8Code.split(",");
    var arrThaiAsciiCode = thaiAsciiCode.split(",");
    List<int> _d = List();
      for (var i = 0; i < txt.length; i++) {
        var d = txt.codeUnitAt(i);
        if(d>251){
          for (var n = 0; n < arrThaiUint8Code.length; n++) {
            if(arrThaiUint8Code[n]==d.toString()){
              d = int.parse(arrThaiAsciiCode[n]);
              break;
            }
          }
        }
        // print(d);
        _d.add(d);
      }

    return _d;
    
  }  
  Uint8List toUint8List(String txt){ //-------------------------------------------------------
    Uint8List _d = Uint8List.fromList(toRawByte(txt));
    return _d;
  } 
  //------------------------------------------------------------------------------------------ 






}

class TextInputFormatter {
}  // Services() ---------------------------------------------------------------------------------------
   // Services() ---------------------------------------------------------------------------------------



class MapHTTP {
  String statusCode;
  MapBody body;

  MapHTTP({
  this.statusCode, 
  this.body, 
  });

  MapHTTP.fromJson(Map<String, dynamic> json) {
    statusCode = json['statusCode'].toString();
    body = MapBody.fromJson(jsonDecode(json['body'].toString()));
  }
  Map<String, dynamic> toJson() {
    final Map<String, dynamic> _data = new Map<String, dynamic>();
    _data['statusCode'] = this.statusCode;
    _data['body'] = this.body.toJson();
    return _data;
  }
}


class MapBody {
  String fnsuccess;
  dynamic data;
  String message;

  MapBody({
    this.fnsuccess, 
    this.data, 
    this.message,
    });
  MapBody.fromJson(Map<String, dynamic> json) {
    fnsuccess = json['fnsuccess'].toString();
    data = json['data'];
    message = json['message'].toString();
  }
  Map<String, dynamic> toJson() { 
    final Map<String, dynamic> _data = new Map<String, dynamic>();
    _data['fnsuccess'] = this.fnsuccess;
    _data['data'] = this.data;
    _data['message'] = this.message;
    return _data;
  }
}


class MapDataLocalCheckIN {
  String fullname;
  String checkin;
  MapDataLocalCheckIN({
    this.fullname,
    this.checkin,
  });
  MapDataLocalCheckIN.fromJson(Map<String, dynamic> json) {
    fullname = json['full_name'].toString();
    checkin = json['checkin'].toString();
  }
  Map<String, dynamic> toJson() {
    final Map<String, dynamic> _data = new Map<String, dynamic>();
    _data['full_name'] = this.fullname;
    _data['checkin'] = this.checkin;
    return _data;
  }
  List toMyLIST(dynamic json,dynamic newData) {
    final List<MapDataLocalCheckIN> _data = new List();
    if(newData==null || newData==''){}
    else{_data.add(MapDataLocalCheckIN.fromJsonToList(newData));}
    for (var item in json) {
      _data.add(MapDataLocalCheckIN.fromJsonToList(item));
    }
    return _data;
  }
  MapDataLocalCheckIN.fromJsonToList(dynamic json) {
    fullname = json['full_name'].toString();
    checkin = json['checkin'].toString();
  }



  

}