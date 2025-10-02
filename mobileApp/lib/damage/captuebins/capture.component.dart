import 'package:flutter/material.dart';

class CaptureBinComponent{

  Widget boxImage(context,setState,contrl,_file,_no){
      return MaterialButton(
        child: Center(
          child: Container(
            width:  320,
            height: 320,
            color: Color.fromRGBO(0, 0, 0, 0.040),
            child: Center(child: dispIMG(context,contrl,_file,_no)),
          ),
        ),
        onPressed: () {
          contrl.getImageMobile(context,setState,_file,_no);
        });
  }

  Widget dispIMG(context,contrl,_file,_no){
    if(_file==null){
      List<String> urlIMG = contrl.urlIMG;
      if(urlIMG.isEmpty){
          return Text('ภาพที่ '+_no.toString(),style: TextStyle(color: Colors.black38));
      } else {
        int no = _no-1;
        if(no >= urlIMG.length || urlIMG[no]==''){
          return Text('ภาพที่ '+_no.toString(),style: TextStyle(color: Colors.black38));
        } else {
          return Stack(
            children: <Widget>[
              Image.network(urlIMG[no],fit: BoxFit.cover,),
              Positioned(
                bottom: 0,
                child: Container(
                  width: 320,
                  alignment: Alignment.center,
                  padding: EdgeInsets.fromLTRB(0, 10, 0, 10),
                  color: Color.fromRGBO(0, 0, 0, 0.30),
                  child: Text('ภาพที่ '+_no.toString(),style: TextStyle(color: Colors.white))),
              ),
            ],
          );
        }
      }
    } else {
      return Stack(
            children: <Widget>[
              Image.file(_file,
                // width: 250,
                // height: 250,
                fit: BoxFit.cover,),
              Positioned(
                bottom: 0,
                child: Container(
                  width: 320,
                  alignment: Alignment.center,
                  padding: EdgeInsets.fromLTRB(0, 10, 0, 10),
                  color: Color.fromRGBO(0, 0, 0, 0.30),
                  child: Text('ภาพที่ '+_no.toString(),style: TextStyle(color: Colors.white))),
              ),
            ],
          );

      // Image.file(_file,
      //           // width: 250,
      //           // height: 250,
      //           fit: BoxFit.cover,);
    }
  }











}