import 'dart:async';
import 'dart:convert';
// import 'dart:ffi';
import 'dart:typed_data';
import 'package:another_flushbar/flushbar.dart';
import 'package:intl/intl.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:http/http.dart' as http;
import 'package:flutterapp/utils/progress_dialog_compat.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

class Services {
  Services();
  final String appVersion = '1.21';

  /// Laravel API root (trailing `/`). All HTTP calls use this via [getData]/[postData].
  String host2 = ApiConfig.normalizedRoot();

  final String keyLocalCheckIN = 'LocalCheckIN';
  final String keyCarID = 'LocalCarID';
  final String keyUserProfile = 'LocalUserProfile';
  final String keyToken = 'LocalToken';
  /// Last logged-in uname (for server-side mobile logs); cleared on sign-out.
  final String keyLogIdentity = 'LocalLogIdentity';

  final String keyAllPOS = 'LocalAllPOS';
  final String keyQRCODE = 'LocalQRCODE';
  final String keyManualAddQRCODE = 'LocalManualAddQRCODE';

  final String bluetoothName = 'TES-GROUP';

  final String companyName = 'ห้างหุ้นส่วน ไทยเอ็นไวรอนเม้นท์ จำกัด';
  final String companyShotName = 'TES Group';



  // Printer TS300 Series WIFI  อย่าลืมตั้งค่า WIFI ในโทรศัพท์มือถือทุกเครื่องแบบ Static IP แล้ว fix ip: 192.168.114.2 ลงไปเลย
  // final String printerIP = '192.168.114.2';
  final String printerIP = '192.168.43.162';

  // false = Emulator ,  true = MobliePhone
  final bool runOnMobliePhone = true; //<<<<<<<<<<<<<<<<<<<<<<< Change MODE ตรงนี้นะครัช

  bool showLoading = true;

  String apiUrl = ''; //'http://www.tes-systems.co.th/EQM/assets/php/transection/select_where_new.php';
  //String apiUrl = 'http://www.tes-systems.co.th/EQM/assets/php/transection/select_where_new.php';

  Future<void> _resolveHost2() async {
    host2 = ApiConfig.normalizedRoot();
  }

  bool _skipAppVersionForUrl(String url) {
    return url == 'api/auth/login' ||
        url == 'api/auth/getUserLogin' ||
        url == 'api/getdatetime' ||
        url == 'api/gethomecollectionstats' ||
        url.startsWith('api/mobile/documents/') ||
        url == 'api/mobile/logs';
  }

  /// API responses include [appver] from the server (often `tb_appversion`).
  /// Treat as OK when this client is **same or newer** than that value — only
  /// block when the server requires a **strictly higher** version than [appVersion].
  bool isClientAppVersionOk(dynamic serverAppVer) {
    if (serverAppVer == null) return true;
    final s = serverAppVer.toString().trim();
    if (s.isEmpty) return true;
    return !_isVersionStringGreater(s, appVersion);
  }

  static bool _isVersionStringGreater(String a, String b) {
    final pa = a.split('.').map((e) => int.tryParse(e.trim()) ?? 0).toList();
    final pb = b.split('.').map((e) => int.tryParse(e.trim()) ?? 0).toList();
    final len = pa.length > pb.length ? pa.length : pb.length;
    while (pa.length < len) {
      pa.add(0);
    }
    while (pb.length < len) {
      pb.add(0);
    }
    for (var i = 0; i < len; i++) {
      if (pa[i] > pb[i]) return true;
      if (pa[i] < pb[i]) return false;
    }
    return false;
  }

  void _logApiResult(String method, Map<String, dynamic> msg) {
    final code = msg['statusCode'];
    final ok = code == 200 || code == '200';
    final level = ok ? 'I' : 'W';
    unawaited(AppFileLogger.instance.log('$method $apiUrl → $code', level: level));
    if (!ok) {
      final body = msg['body'];
      var s = body is String ? body : body.toString();
      if (s.length > 600) s = '${s.substring(0, 600)}…';
      unawaited(AppFileLogger.instance.log('  body: $s', level: 'W'));
    }
  }

  Future<dynamic> getData(params,context,aaa) async {
    Map<String, dynamic> msg = <String, dynamic>{'statusCode': -1, 'body': ''};
    await _resolveHost2();

    // print('host: ' + host2);

    ProgressDialog pr; // = new ProgressDialog();
    pr = ProgressDialog(context, type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
    try {
      if (showLoading == true) {
        await pr.show();
      }
    } catch (_) {
      // ProgressDialog can throw if [context] is no longer valid; skip loading UI.
    }

        await getToken().then((token) async{
        //print(token);
        final headers = <String, String>{};
        if (token.isNotEmpty) {
          headers['Authorization'] = 'Bearer $token';
        }
        try {
        var res = await AppApiClient.instance.get(apiUrl, headers: headers);

        if(res.statusCode==200){
            // msg = {"statusCode":res.statusCode, "body": res.body.toString()};
            var body = json.decode(res.body.toString());
            final skipVer = _skipAppVersionForUrl(apiUrl);
            if (skipVer || isClientAppVersionOk(body["appver"])) {
            msg = {"statusCode":res.statusCode, "body": res.body.toString()};
            } else{
            if(showLoading==true){pr.hide();}
            alertOK(context, 'อัพเดทเวอร์ชั่น!!!',
                'โปรดอัปเดตแอปเป็นเวอร์ชัน ${body["appver"]} ขึ้นไป (เวอร์ชันปัจจุบัน $appVersion)');
            msg = {"statusCode":"AppVersion", "body": 'error!!! Status: App Version error!!!'};
            }
        } else {
        msg = {"statusCode":res.statusCode, "body": 'error!!! Status: ${res.statusCode}'};
        }
        } on TimeoutException {
          msg = <String, dynamic>{
            'statusCode': 408,
            'body': 'error!!! Request timeout',
          };
        } on http.ClientException catch (e) {
          msg = <String, dynamic>{
            'statusCode': -1,
            'body': 'error!!! Network: ${e.message}',
          };
        }
        }); // getToken()
    if(showLoading==true){pr.hide();}
    _logApiResult('GET', msg);
    return msg;
  }
  
  Future<dynamic> postData(params,context,aaa) async {
    Map<String, dynamic> msg = <String, dynamic>{'statusCode': -1, 'body': ''};
    await _resolveHost2();

    // print('host: ' + host2);

    ProgressDialog pr; // = new ProgressDialog(context);
    pr = ProgressDialog(context, type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
    if(showLoading==true){await pr.show();}

    try {
        await getToken().then((token) async{
        //print(host + apiUrl);
        //print(params);
        final headers = <String, String>{
        'Content-Type': 'application/x-www-form-urlencoded; charset=utf-8',
        };
        if (token.isNotEmpty) {
          headers['Authorization'] = 'Bearer $token';
        }
        try {
        var res =
            await AppApiClient.instance.post(apiUrl, headers: headers, body: params);

        //print(res.body.toString());
        if(res.statusCode==200){
            // msg = {"statusCode":res.statusCode, "body": res.body};
            var body = json.decode(res.body.toString());
            final skipVer = _skipAppVersionForUrl(apiUrl);
            if (skipVer || isClientAppVersionOk(body["appver"])) {
            msg = {"statusCode":res.statusCode, "body": res.body.toString()};
            } else{
            // pr.hide();
            alertOK(context, 'อัพเดทเวอร์ชั่น!!!',
                'โปรดอัปเดตแอปเป็นเวอร์ชัน ${body["appver"]} ขึ้นไป (เวอร์ชันปัจจุบัน $appVersion)');
            msg = {"statusCode":"AppVersion", "body": 'error!!! Status: App Version error!!!'};
            }
        //print(msg);
        } else {
        msg = {"statusCode":res.statusCode, "body": 'error!!! Status: ${res.statusCode} body: ${res.body}'};
        //print(msg);
        }
        } on TimeoutException {
          msg = <String, dynamic>{
            'statusCode': 408,
            'body': 'error!!! Request timeout',
          };
        } on http.ClientException catch (e) {
          msg = <String, dynamic>{
            'statusCode': -1,
            'body': 'error!!! Network: ${e.message}',
          };
        }
        }); // getToken()
    } finally {
      if (showLoading == true) {
        pr.hide();
      }
    }
    _logApiResult('POST', msg);
    return msg;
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
    var jsonToken = json.decode(localToken) as Map<String, dynamic>;
    // Laravel `AuthController::login` sends `original_token` (plain Sanctum token). Prefer it
    // so we never hit `fnDeCryptToken` substring edge cases (RangeError on bad indices).
    final plain = jsonToken['original_token'];
    if (plain != null && plain.toString().trim().isNotEmpty) {
      return plain.toString();
    }
    String token = jsonToken['tes_token'].toString();
    String secret = jsonToken['secret'].toString();
    try {
      return fnDeCryptToken(token, secret);
    } catch (_) {
      return '';
    }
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
          builder: (context) => AlertDialog(
            title: Text(title),
            content: Text(content,style: AppTheme.prompt(fontSize: 13,color: AppTheme.gray600),),
            actions: <Widget>[
              TextButton(
                onPressed: () => Navigator.of(context).pop(false),
                child: Text('No',style: AppTheme.prompt(color: AppTheme.error),),
              ),
              TextButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: Text('Yes'),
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
        builder: (context) => AlertDialog(
          title: Text(title),
          content: Text(
            content,textAlign: TextAlign.center,
            style: AppTheme.prompt(color: AppTheme.gray600),
          ),
          actions: <Widget>[
            TextButton(
              onPressed: () { Navigator.of(context).pop(true); result = false; },
              child: Text('ยกเลิก',style: AppTheme.prompt(color: AppTheme.error),),
            ),
            TextButton(
              onPressed: () { Navigator.of(context).pop(true); result = true; },
              child: Text('ยืนยัน'),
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
        builder: (context) => AlertDialog(
          title: Text(title),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
            Text(
              content,textAlign: TextAlign.center,
              style: AppTheme.prompt(color: AppTheme.gray600),
            ),
            TextField(
              controller: editingEnterData,
              decoration: InputDecoration(labelText: ""),
              keyboardType: TextInputType.number,
              // inputFormatters: <TextInputFormatter>[FilteringTextInputFormatter.digitsOnly],              
            ),
            // Row(
            //   mainAxisAlignment: MainAxisAlignment.center,
            //   children: [
            //   new TextButton(
            //     onPressed: () {editingEnterData.text=''; Navigator.of(context).pop(true);  },
            //     child: new Text('ยกเลิก',style: TextStyle(color: Colors.red),),
            //   ),
            //   new TextButton(
            //     onPressed: () { Navigator.of(context).pop(true); },
            //     child: new Text('ยืนยัน'),
            //   ),              
            // ],)
          ],),
          actions: <Widget>[
            TextButton(
              onPressed: () {editingEnterData.text=''; Navigator.of(context).pop(true);  },
              child: Text('ยกเลิก',style: AppTheme.prompt(color: AppTheme.error),),
            ),
            TextButton(
              onPressed: () { Navigator.of(context).pop(true); },
              child: Text('ยืนยัน'),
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
          builder: (context) => AlertDialog(
            title: Text(title),
            content: Text(content,style: AppTheme.prompt(fontSize: 13,color: AppTheme.gray600),textAlign: TextAlign.center,),
            actions: <Widget>[
              TextButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: Text('OK'),
              ),
            ],
          ),
        )) ??
        false;
  }   

  Flushbar flushBarAlert(dynamic context,String title,String message,int duration,bool colorRED){
    Color color = Colors.white;
    if(colorRED==true){color=Colors.red;}
    late final Flushbar fsh;
    fsh = Flushbar(
      titleText: Text(title,style: AppTheme.prompt(color: color),),
      messageText: Text(message,style: AppTheme.prompt(color: Colors.white70,fontSize: 12),),
      // title:  _title,
      // message:  _message,
      duration:  Duration(seconds: duration),
      reverseAnimationCurve: Curves.decelerate,
      //forwardAnimationCurve: Curves.elasticOut,      
      isDismissible: true,
      mainButton: TextButton(
        onPressed: () { fsh.dismiss(true); },
        child: Text(
          "ปิด",
          style: AppTheme.prompt(color: const Color(0xFFFCD34D)),
        ),
      ),      
    )..show(context);
    return fsh;
  }

  ProgressDialog loadingService(context){
    return ProgressDialog(context,type: ProgressDialogType.plain, isDismissible: true, showLogs: true);
  }



  String fnnum(dynamic number, int decimal) {
    const formats = <int, String>{
      0: '#,##0',
      1: '#,##0.0',
      2: '#,##0.00',
      3: '#,##0.000',
      4: '#,##0.0000',
    };
    final format = formats[decimal] ?? '#,##0.00';
    final f = NumberFormat(format, 'en_US');
    final raw = number?.toString().trim() ?? '';
    final parsed = double.tryParse(raw) ?? 0.0;
    return f.format(parsed).toString();
  }


  //Convert String to RawByte เพราะ CodeAscii ภาษาไทย ไม่ตรงกัน --------------------------------
  List<int> toRawByte(String txt){
    final String thaiUint8Code = "3585,3586,3587,3588,3589,3590,3591,3592,3593,3594,3595,3596,3597,3598,3599,3600,3601,3602,3603,3604,3605,3606,3607,3608,3609,3610,3611,3612,3613,3614,3615,3616,3617,3618,3619,3620,3621,3622,3623,3624,3625,3626,3627,3628,3629,3630,3631,3632,3633,3634,3635,3636,3637,3638,3639,3640,3641,3642,3647,3648,3649,3650,3651,3652,3653,3654,3655,3656,3657,3658,3659,3660,3661,3662,3663,3664,3665,3666,3667,3668,3669,3670,3671,3672,3673,3674,3675";
    final String thaiAsciiCode = "161,162,163,164,165,166,167,168,169,170,171,172,173,174,175,176,177,178,179,180,181,182,183,184,185,186,187,188,189,190,191,192,193,194,195,196,197,198,199,200,201,202,203,204,205,206,207,208,209,210,211,212,213,214,215,216,217,218,223,224,225,226,227,228,229,230,231,232,233,234,235,236,237,238,239,240,241,242,243,244,245,246,247,248,249,250,251";
    var arrThaiUint8Code = thaiUint8Code.split(",");
    var arrThaiAsciiCode = thaiAsciiCode.split(",");
    List<int> d0 = <int>[];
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
        d0.add(d);
      }

    return d0;
    
  }  
  Uint8List toUint8List(String txt){ //-------------------------------------------------------
    Uint8List d = Uint8List.fromList(toRawByte(txt));
    return d;
  } 
  //------------------------------------------------------------------------------------------ 






}

class MapHTTP {
  String statusCode;
  MapBody body;

  MapHTTP({
    required this.statusCode,
    required this.body,
  });

  factory MapHTTP.fromJson(Map<String, dynamic> json) {
    return MapHTTP(
      statusCode: json['statusCode'].toString(),
      body: MapBody.fromJson(
        jsonDecode(json['body'].toString()) as Map<String, dynamic>,
      ),
    );
  }
  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['statusCode'] = statusCode;
    data['body'] = body.toJson();
    return data;
  }
}


class MapBody {
  String fnsuccess;
  dynamic data;
  String message;

  MapBody({
    required this.fnsuccess,
    required this.data,
    required this.message,
  });
  MapBody.fromJson(Map<String, dynamic> json)
      : fnsuccess = json['fnsuccess'].toString(),
        data = json['data'],
        message = json['message'].toString();
  Map<String, dynamic> toJson() { 
    final Map<String, dynamic> map = <String, dynamic>{};
    map['fnsuccess'] = fnsuccess;
    map['data'] = data;
    map['message'] = message;
    return map;
  }
}


class MapDataLocalCheckIN {
  String fullname;
  String checkin;
  MapDataLocalCheckIN({
    required this.fullname,
    required this.checkin,
  });
  factory MapDataLocalCheckIN.fromJson(Map<String, dynamic> json) {
    return MapDataLocalCheckIN(
      fullname: json['full_name'].toString(),
      checkin: json['checkin'].toString(),
    );
  }
  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['full_name'] = fullname;
    data['checkin'] = checkin;
    return data;
  }
  List<MapDataLocalCheckIN> toMyLIST(dynamic json, dynamic newData) {
    final List<MapDataLocalCheckIN> data = <MapDataLocalCheckIN>[];
    if (newData == null || newData == '') {
    } else {
      data.add(MapDataLocalCheckIN.fromJsonToList(newData));
    }
    for (var item in json) {
      data.add(MapDataLocalCheckIN.fromJsonToList(item));
    }
    return data;
  }
  factory MapDataLocalCheckIN.fromJsonToList(dynamic json) {
    return MapDataLocalCheckIN(
      fullname: json['full_name'].toString(),
      checkin: json['checkin'].toString(),
    );
  }



  

}