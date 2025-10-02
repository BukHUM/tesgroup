import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/printreceipt.dart';
import 'imagesdoca5.controller.dart';


class ImagesDocA5Page extends StatefulWidget {
  final String docno;
  final String docname;
  ImagesDocA5Page({Key key, @required this.docno,this.docname}) : super(key: key);


  @override
  _ImagesDocA5PageState createState() => _ImagesDocA5PageState();
}





class _ImagesDocA5PageState extends State<ImagesDocA5Page> {
  ImageDocA5Controller contrl = new ImageDocA5Controller();

void initState() {
  contrl.docno = this.widget.docno;
  contrl.docname = this.widget.docname;
  contrl.doca5 = List();
  new Future.delayed(const Duration(milliseconds: 100),(){
    contrl.getData(context, setState);

  });
  super.initState();
}




  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
          title: Text('รายการพิมพ์เอกสาร'),
          centerTitle: true,
      ),
      body:Container(
            child: ListView.builder(
              shrinkWrap: true,
              itemCount: contrl.doca5.length,
              itemBuilder: (context, index) {
                return 
                Container(
                  alignment: Alignment.centerLeft, 
                  padding: EdgeInsets.fromLTRB(0, 8, 0, 8),
                  color: Colors.black54,
                  child:  
                    FlatButton(onPressed: () {
                        contrl.sendimagetoexternal(index);
                      },  
                      child: 
                        Image.memory(base64Decode(contrl.doca5[index].url))
                        // Text('${contrl.doca5[index].url}'),
                      )
                );
              },
            ),
      ) ,
      bottomNavigationBar: BottomAppBar(color: Colors.green.shade100, child: btnPrintReceipt() ),
    );
  }

  Widget btnPrintReceipt() {
    return RaisedButton(
      color: Colors.white,
      textColor: Colors.white,
      onPressed: () {
  final List<Map<String, dynamic>> data = [
    {
      'title': 'Produk 1',
      'price': 10000,
      'qty': 2,
      'total_price': 20000,
      'docno': contrl.docno,
    }];

        Navigator.push(context,MaterialPageRoute(builder: (_) => PrintReceipt(data)));

        // MaterialPageRoute materialPageRoute =
        //     MaterialPageRoute(builder: (BuildContext context) => PrintReceipt(data: data1));
        // Navigator.of(context)
        //     .push(materialPageRoute) //เร้าท์นี้จะทำให้มีปุ่ม backButton
        //     .then((value) { });
      },
      
      //textColor: Colors.white,
      padding: const EdgeInsets.fromLTRB(0, 8, 0, 0),
      child: Container(
        height: 40.0,
        width: 200.0,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: <Color>[
              Color(0xFFF57F17),
              Color(0xFFFDD835),
            ],
          ),
        ),
        //padding: const EdgeInsets.only(top: 18.0, bottom: 18.0),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            new Text('พิมพ์ฉบับย่อ',textAlign: TextAlign.center,style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            //new Text('นำขึ้นรถ TES. (${qty}ถัง)',style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
          ],
        ),
      ),
    );
  }

}