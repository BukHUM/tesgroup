import 'dart:io';
import 'dart:typed_data';
import 'package:flutter/foundation.dart';
// import 'package:http/http.dart' as http;
import 'package:flutter/material.dart';
import 'package:esys_flutter_share/esys_flutter_share.dart';

class TestShare extends StatefulWidget {
  @override
  _TestShareState createState() => _TestShareState();
}

class _TestShareState extends State<TestShare> {


  
  String fileURL = 'http://tesgroup.dyndns-ip.com:8010/eqmPDF/DocA5/imgs/TESD039/doc011.png';


  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('data'),
      ),
      body: Image.network(fileURL),
      floatingActionButton: FloatingActionButton(onPressed: (){
        btnOnPress();
      },),
      
    );
  }





void btnOnPress() async{
var request = await HttpClient().getUrl(Uri.parse(fileURL));
var response = await request.close();
Uint8List bytes = await consolidateHttpClientResponseBytes(response);
await Share.file('doc 01/1', 'doc011.jpg', bytes, 'image/jpg');

  // var res = await http.get(fileURL);
  // var filePath = await ImagePickerSaver.saveFile(fileData: res.bodyBytes);
  // String base64IMG = filePath;
  // final ByteData bytes = await rootBundle.load(base64IMG);
  // await Share.file('doc011.png', 'doc011.png', bytes.buffer.asUint8List(), 'image/png');

}





}

