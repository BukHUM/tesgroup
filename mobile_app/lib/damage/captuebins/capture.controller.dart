import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/utils/services.dart';
import 'opencamera.page.dart';
import 'package:image_cropper/image_cropper.dart';
import 'package:image_picker/image_picker.dart';
import 'package:flutterapp/utils/app_debug_log.dart';

class CaptureBinController {
  String qrid = '';
  String qrcode = '';
  File? img1;
  File? img2;
  File? img3;
  File? img4;
  File? img5;
  List<String> urlIMG = <String>[];

  final ImagePicker _picker = ImagePicker();
  final ImageCropper _cropper = ImageCropper();

  void gotoOpenCameraPage(context, data, setState) {
    MaterialPageRoute materialPageRoute =
        MaterialPageRoute(builder: (BuildContext context) => const OpenCameraPage());
    Navigator.of(context)
        .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
        .then((value) {
      if (value != null) {
        setState(() {
          // ...
        });
      }
    });
  }

  Future<void> getImageMobile(
      BuildContext context, void Function(void Function()) setState, int no) async {
    final XFile? picked = await _picker.pickImage(source: ImageSource.camera);
    if (picked == null) return;

    final CroppedFile? cropped = await _cropper.cropImage(
      sourcePath: picked.path,
      aspectRatio: const CropAspectRatio(ratioX: 1, ratioY: 1),
      compressQuality: 100,
      maxWidth: 700,
      maxHeight: 700,
      compressFormat: ImageCompressFormat.jpg,
      uiSettings: [
        AndroidUiSettings(
          toolbarColor: Colors.deepOrange,
          toolbarTitle: 'RPS Cropper',
          statusBarLight: false,
          backgroundColor: Colors.white,
        ),
      ],
    );
    if (cropped == null) return;
    if (!context.mounted) return;

    final File croppedFile = File(cropped.path);

    await seveIMAGE(context, croppedFile, no).then((value) {
      if (!context.mounted) return;
      setState(() {
        switch (no) {
          case 1:
            img1 = croppedFile;
            break;
          case 2:
            img2 = croppedFile;
            break;
          case 3:
            img3 = croppedFile;
            break;
          case 4:
            img4 = croppedFile;
            break;
          case 5:
            img5 = croppedFile;
            break;
        }
      });
    }).catchError((onError) {
      if (!context.mounted) return;
      appDebugLog(onError);
      Services().alertYesNo(
          context, 'ผิดพลาด!!!', onError.toString().substring(0, 50));
    });
  }

  void getImageServer(context, setState) {
    urlIMG = <String>[];
    final sv = Services();
    sv.showLoading = false;
    final String host = ApiConfig.normalizedRoot();
    final params = {'qrcode': qrcode};
    sv.apiUrl = 'api/damage/binswaitapprove/image/get';
    sv.postData(params, context, null).then((res) {
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
          setState(() {
            String urlIMG1 = body['img1'].toString();
            String urlIMG2 = body['img2'].toString();
            String urlIMG3 = body['img3'].toString();
            String urlIMG4 = body['img4'].toString();
            String urlIMG5 = body['img5'].toString();
            String path = body['path'].toString();
            if (urlIMG1 != '') {
              urlIMG1 = host + path + urlIMG1;
            }
            if (urlIMG2 != '') {
              urlIMG2 = host + path + urlIMG2;
            }
            if (urlIMG3 != '') {
              urlIMG3 = host + path + urlIMG3;
            }
            if (urlIMG4 != '') {
              urlIMG4 = host + path + urlIMG4;
            }
            if (urlIMG5 != '') {
              urlIMG5 = host + path + urlIMG5;
            }
            urlIMG
              ..clear()
              ..add(urlIMG1)
              ..add(urlIMG2)
              ..add(urlIMG3)
              ..add(urlIMG4)
              ..add(urlIMG5);
          });
        } else {
          appDebugLog('Error3!!! getImageServer():  ${res['body']}');
        }
      } else {
        appDebugLog('Error2!!! getImageServer():  ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! getImageServer():  $onError');
    });
  }

  Future<bool> seveIMAGE(context, File file, int no) async {
    bool success = false;
    final sv = Services();
    sv.showLoading = false;
    final bytes = file.readAsBytesSync();
    String strIMG64 = base64Encode(bytes);
    final params = {'qrcode': qrcode, 'no': no.toString(), 'img': strIMG64};
    sv.apiUrl = 'api/damage/binswaitapprove/image/save';
    await sv.postData(params, context, null).then((res) {
      appDebugLog(res);
      if (res['statusCode'] == 200) {
        final body = json.decode(res['body']);
        appDebugLog(body);
        if (body['fnsuccess'] == 'true') {
        } else {
          appDebugLog('Error3!!! seveIMAGE():  ${res['body']}');
          String err = body['err'].toString().trim();
          if (err != '') {
            Services().alertOK(context, 'ผิดพลาด!!!', body['message'].toString());
          }
        }
      } else {
        appDebugLog('Error2!!! seveIMAGE():  ${res['body']}');
      }
    }).catchError((onError) {
      appDebugLog('Error1!!! seveIMAGE():  $onError');
    });
    success = true;
    return success;
  }
}
