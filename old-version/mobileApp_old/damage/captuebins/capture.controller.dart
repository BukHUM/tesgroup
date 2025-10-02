import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutterapp/utils/services.dart';
import 'opencamera.page.dart';
import 'package:image_cropper/image_cropper.dart';
import 'package:image_picker/image_picker.dart';

class CaptureBinController{
String qrid;
String qrcode;
File img1;
File img2;
File img3;
File img4;
File img5;
List<String> urlIMG;



  gotoOpenCameraPage(context,data,setState){
      MaterialPageRoute materialPageRoute =
          MaterialPageRoute(builder: (BuildContext context) => OpenCameraPage());
      Navigator.of(context)
          .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
          .then((value) {
            // print(value);
            if(value!=null){
              setState((){
                // ...
              });
            }
          });
      //Navigator.of(context).pushAndRemoveUntil(materialPageRoute,(Route<dynamic>route)=>false); //เร้าท์นี้จะ ไม่มีปุ่ม backButton
    }


  void getImageMobile(context,setState,File _file,int no) async {
        // ignore: deprecated_member_use
        File image = await ImagePicker.pickImage(source: ImageSource.camera);
      if(image != null){
          File cropped = await ImageCropper.cropImage(
              sourcePath: image.path,
              aspectRatio: CropAspectRatio(
                  ratioX: 1, ratioY: 1),
              compressQuality: 100,
              maxWidth: 700,
              maxHeight: 700,
              compressFormat: ImageCompressFormat.jpg,
              androidUiSettings: AndroidUiSettings(
                toolbarColor: Colors.deepOrange,
                toolbarTitle: "RPS Cropper",
                statusBarColor: Colors.deepOrange.shade900,
                backgroundColor: Colors.white,
              )
          );
          
          await seveIMAGE(context,cropped,no).then((value){
              setState((){
                if(no==1){img1 = cropped;}
                if(no==2){img2 = cropped;}
                if(no==3){img3 = cropped;}
                if(no==4){img4 = cropped;}
                if(no==5){img5 = cropped;}
                _file = cropped;
              });
          }).catchError((onError){
            print(onError);
            Services().alertYesNo(context, 'ผิดพลาด!!!', onError.toString().substring(0,50));
          });
    } else {
          setState((){
            _file = null;
          });         
          print('null');
    }
  }

  void getImageServer(context,setState) {
    urlIMG = List();
    Services sv = new Services();
    String host = sv.host1;
    if(sv.runOnMobliePhone){host = sv.host2;}
    final params = {"qrcode":qrcode};
    sv.apiUrl = 'api/damage/binswaitapprove/image/get';
    sv.postData(params,context,null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        print(body);
        if (body['fnsuccess'] == 'true') {
          setState((){
            String urlIMG1 = body['img1'].toString();
            String urlIMG2 = body['img2'].toString();
            String urlIMG3 = body['img3'].toString();
            String urlIMG4 = body['img4'].toString();
            String urlIMG5 = body['img5'].toString();
            String path = body['path'].toString();
            if(urlIMG1!=''){urlIMG1=host+path+urlIMG1;}
            if(urlIMG2!=''){urlIMG2=host+path+urlIMG2;}
            if(urlIMG3!=''){urlIMG3=host+path+urlIMG3;}
            if(urlIMG4!=''){urlIMG4=host+path+urlIMG4;}
            if(urlIMG5!=''){urlIMG5=host+path+urlIMG5;}
            urlIMG.add(urlIMG1);
            urlIMG.add(urlIMG2);
            urlIMG.add(urlIMG3);
            urlIMG.add(urlIMG4);
            urlIMG.add(urlIMG5);
          });
        } else {
          print('Error3!!! getImageServer():  '+res['body'].toString());
        }
      } else {
        print('Error2!!! getImageServer():  '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! getImageServer():  ' + onError.toString());
    });    
  }

  Future<bool> seveIMAGE(context, File _file,int no) async{
    bool success = false;
    Services sv = new Services();
    final bytes = _file.readAsBytesSync();
    String strIMG64 = base64Encode(bytes);
    // strIMG64="";
    final params = {"qrcode": qrcode, "no": no.toString(), "img": strIMG64};
    // print(params);
    sv.apiUrl = 'api/damage/binswaitapprove/image/save';
    await sv.postData(params,context,null).then((res) {
      print(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        print(body);
        if (body['fnsuccess'] == 'true') {

        } else {
          print('Error3!!! seveIMAGE():  '+res['body']);
          String err = body['err'].toString().trim();
          if(err!=""){
            Services().alertOK(context, "ผิดพลาด!!!", body['message'].toString());
          }
        }
      } else {
        print('Error2!!! seveIMAGE():  '+res['body'].toString());
      }
    }).catchError((onError) {
      print('Error1!!! seveIMAGE():  ' + onError.toString());
    }); 
    success = true;
    return success;
  } 









}