import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/home/home1.dart';
import 'package:flutterapp/manual/manual.page.dart';
import 'package:flutterapp/utils/services.dart';


class Login extends StatefulWidget {
  @override
  _LoginState createState() => _LoginState();
}

class _LoginState extends State<Login> {
  TextEditingController unameController = new TextEditingController();
  TextEditingController passwordController = new TextEditingController();
  String appVer = Services().appVersion;

  @override
  void initState() {
    setState(() {
      unameController.text = '';
    });
    //RESET-TOKEN
    //Services().setGlobalVariable(Services().keyToken, '').then((value) {});
    
    Services().useHostFromZCom(context).then((value){
      if(value==true){
        new Future.delayed(const Duration(milliseconds: 250), checkToken);
      }
    });


    super.initState();
  }


  checkToken() async{
    Services().getGlobalVariable(Services().keyToken).then((value) {
      // print('getGlobalVariable: '+value);
      if(value.trim()!=''){
        Services().accessAuthToken(context).then((res){
          if(res!=null){
            // print(res);
            if(res['statusCode'].toString()=="200"){
                var body = json.decode(res['body'].toString());
                if(body['fnsuccess'].toString()=='true'){

                    // print(body['allpos'].toString());
                    Services().setGlobalVariable(Services().keyAllPOS, json.encode(body['allpos'])).then((value) {
                    Services().setGlobalVariable(Services().keyQRCODE, json.encode(body['qr'])).then((value) {
                        dynamic userinfo = body['user'][0];
                        Services().setGlobalVariable(Services().keyUserProfile, res.toString()).then((value) {
                          // pr.hide();
                          sendEnterDataManual().then((value){
                            new Future.delayed(const Duration(milliseconds: 250),(){
                                MaterialPageRoute materialPageRoute =
                                  MaterialPageRoute(builder: (BuildContext context) => MyHome(userinfo: userinfo));
                                  //Navigator.of(context).push(materialPageRoute); เร้าท์นี้จะทำให้มีปุ่ม backButton
                                  Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false);
                                });
                            });
                          });
                    });
                    });
                    

                }
            }
          } else {
            
          }
        }).catchError((onError){});
      } else {  }
    }).catchError((onError){});

    return null;
  }




// Widget
  Widget myLogo() {
    return Container(
      width: 120.0,
      height: 120.0,
      child: Image.asset('images/logo.png'),
      //child: Image.asset('images/tes1.jpg'),
    );
  }

  Widget myProgramName1() {
    return Text(
      'โปรแกรม',
      style: TextStyle(fontSize: 24.0, color: Colors.green.shade200),
    );
  }

  Widget myProgramName2() {
    return Text(
      'บริหารจัดการมูลฝอย',
      style: TextStyle(fontSize: 28.0, color: Colors.green.shade200),
    );
  }

  Widget myCompany() {
    return Text(
      Services().companyName,
      style: TextStyle(fontSize: 12.0, color: Colors.grey.shade400),
    );
  }

  Widget myInputUserName() {
    return Container(
      width: 250.0,
      child: TextField(
        controller: unameController,
        decoration: InputDecoration(
            icon: Icon(
              Icons.face,
              size: 32.0,
              color: Colors.green,
            ),
            labelText: 'ไอดีพนักงาน',
            labelStyle: TextStyle(
              color: Colors.green.shade200,
            )),
      ),
    );
  }

  Widget myInputPassWord() {
    return Container(
      width: 250.0,
      child: TextField(
        controller: passwordController,
        decoration: InputDecoration(
            icon: Icon(
              Icons.vpn_key,
              size: 32.0,
              color: Colors.green,
            ),
            labelText: 'รหัสผ่าน',
            labelStyle: TextStyle(
              color: Colors.green.shade200,
            )),
      ),
    );
  }

  Widget myButtonLogin() {
    setState(() {
      loginAlert = '';
    });

    return RaisedButton(
      color: Colors.green.shade400,
      padding: EdgeInsets.fromLTRB(28, 15, 28, 15),
      onPressed: () //async
      {
        login();
      },
      child: Text(
        'เข้าสู่ระบบ',
        style: TextStyle(color: Colors.white),
      ),
    );
  }

  void login() {
    Services sv1 = new Services();
    sv1.showLoading = false;
    sv1.loadingService(context).show();
    sv1.useHostFromZCom(context).then((value) async{
      if(value==true){
        // new Future.delayed(const Duration(milliseconds: 250), (){
          var params = {"uname": unameController.text, "password": passwordController.text};
          Services sv = new Services();
            sv.showLoading = false;
            sv.apiUrl = 'api/auth/login';
            // print(sv.apiUrl);
            await sv.postData(params,context,null).then((res) async{
              // print('res: ' + res.toString());
              if(res['statusCode']==200){
                passwordController.text = '';
                await saveToken(res).then((value){
                  new Future.delayed(const Duration(milliseconds: 100), (){
                    sv1.loadingService(context).hide();
                  });
                });
              } else {
                setState(() {
                  loginAlert = '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง!!!';
                });
                passwordController.text = '';
                sv1.loadingService(context).hide();
              }
            })
            .catchError((onError){
              sv1.loadingService(context).hide();
              print('err1->myButtonLogin(): ' + onError.toString());
            });
        // });
      } else {
        sv1.loadingService(context).hide();
        //
      }
    });    
  }

  Future<bool> sendEnterDataManual() async{
    bool succ = false;
    Services sv1 = new Services();
    sv1.showLoading = false;
    await sv1.getGlobalVariable(sv1.keyManualAddQRCODE).then((datas) async{
      if(datas==""){
        succ = true;
        return succ;
      }
      else {
        final sv = new Services();
        final params = {"data": datas};
        sv.showLoading = false;
        sv.apiUrl = 'api/localstorage/data/save';
        await sv.postData(params,context,null).then((res) {
          succ = true;
          print('***********************');
          print(res);
          if (res['statusCode'] == 200) {
            final body = json.decode(res['body']);
            // print(body);
            if (body['fnsuccess'] == 'true') {
              Services().setGlobalVariable(Services().keyManualAddQRCODE,"").then((value){});
            } else {
              print('Error3!!! '+res['body'].toString());
            }
          } else {
            print('Error2!!! '+res['body'].toString());
          }
          return succ;
        }).catchError((onError) {
          succ = true;
          print('Error1!!! getTransection():  ' + onError.toString());
          return succ;
        });  
      }
    });
    return succ;
  }

  Future<bool> saveToken(var res) async {
    var body = json.decode(res['body'].toString());
    if(body['fnsuccess'].toString()=='true'){
        Services sv = new Services();
        sv.showLoading = false;
        await sv.setGlobalVariable(sv.keyAllPOS, json.encode(body['allpos'])).then((value) async {
        await sv.setGlobalVariable(sv.keyQRCODE, json.encode(body['qr'])).then((value) async {
            String jsonBody = json.encode({"tes_token": body['tes_token'], "secret": body['secret']});
            sv.setGlobalVariable(sv.keyToken, jsonBody)
            .then((value) async{
              //print(jsonBody);
              dynamic userinfo = body['user'][0];

              new Future.delayed(const Duration(milliseconds: 100), (){
                  sendEnterDataManual().then((value){
                      // new Future.delayed(const Duration(milliseconds: 10),(){
                          MaterialPageRoute materialPageRoute =
                              MaterialPageRoute(builder: (BuildContext context) => MyHome(userinfo: userinfo));
                              //Navigator.of(context).push(materialPageRoute); เร้าท์นี้จะทำให้มีปุ่ม backButton
                              Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false);        
                      // });
                  });                
              });

              // print(userinfo);
            });
        });
        });
      return true;
    } else {
      setState(() {
        loginAlert = '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง!!! ';
        loginAlert += '['+body['message'].toString()+']';
      });
      passwordController.text = ''; 
      return false;    
    }
  }

  Widget myButtonClear() {
    return OutlineButton(
      padding: EdgeInsets.fromLTRB(35, 15, 35, 15),
      onPressed: () {
        print('You click Clear.');
        //ScanQrBin().scaQRCode();
        unameController.text = '';
        passwordController.text = '';
      },
      child: Text('เคลียร์'),
    );
  }

  Widget myButtonManualPage() {
    return OutlineButton(
      padding: EdgeInsets.fromLTRB(63, 12, 63, 12),
      onPressed: () {
        print('You click myButtonManualPage.');
        MaterialPageRoute materialPageRoute = MaterialPageRoute(builder: (BuildContext context) => ManualPage());
        Navigator.of(context)
            .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
            .then((value) {
              //...
            });
      },
      child: Text('ทำรายการฉุกเฉิน!!!'),
    );
  }

  Widget myRowButton() {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        myButtonLogin(),
        SizedBox(
          width: 15.0,
        ),
        myButtonClear(),
      ],
    );
  }

  String loginAlert='';
  Widget myAlert(){
    if(loginAlert==''){
      return SizedBox();
    } else {
      return Container(padding: EdgeInsets.fromLTRB(0, 15, 0, 0), 
            child: Text(loginAlert,style: TextStyle(color: Colors.red,fontSize: 12.0),));
    }
 }

//-------------------------------------------------------------------

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: ListView(
            children: <Widget>[
              Container(
                height: MediaQuery.of(context).size.height - 20,
                child: Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: <Widget>[
                      myLogo(),
                      myProgramName1(),
                      myProgramName2(),
                      myCompany(),
                      //SizedBox(height: 10.0),
                      myInputUserName(),
                      myInputPassWord(),
                      myAlert(),
                      SizedBox(height: 20.0),
                      myRowButton(),
                      SizedBox(height: 10.0),
                      myButtonManualPage(),
                      SizedBox(height: 25.0,),
                      Text('Moblie Application  v.'+appVer + '  (beta)',style: TextStyle(fontSize: 10,color: Colors.orange[400]),),
                    ],
                  ),
                ),
              ),
            ],
          ),
    );
  }




}
