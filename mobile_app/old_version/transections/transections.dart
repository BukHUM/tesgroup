import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutterapp/transections/model.teansection.dart';
import 'package:flutterapp/utils/services.dart';

class Transection extends StatefulWidget {
  @override
  _TransectionState createState() => _TransectionState();
}

class _TransectionState extends State<Transection> {
  //
  List<TransectionModel> transections = [];
  TextStyle textStyle1 = TextStyle(fontSize: 10.0);
  TextStyle textStyle2 = TextStyle(fontSize: 9.0, color: Colors.grey.shade400);
  TextStyle textStyle3 = TextStyle(fontSize: 14.0, color: Colors.green);
  TextStyle textStyle4 = TextStyle(fontSize: 9.0);

  @override
  void initState() {
    super.initState();
    fetchPostView();
  }


  Future fetchPostView() async {
    Services sv = Services();
    List<TransectionModel> _transections = [];
    var param = {"where": "5", "txt": "2020/05/04", "uname": "123"};
    var response = await sv.postData(param,context,null);
    if (response.statusCode == 200) {
      //print(response.body);
      var map = json.decode(response.body);
      for (var item in map) {
        _transections.add(TransectionModel.fromJson(item));
      }
      setState(() {
        transections = _transections;
      });
    }
  }

  Widget colOrderID(int i) {
    String ordid = '000000000000000' + transections[i].ordId;
    const int length = 11;
    int start = ordid.length - length;
    ordid = ordid.substring(start, length + start);

    return Row(
      children: <Widget>[
        Container(
          //width: (MediaQuery.of(context).size.width * 0.5)-10.0,
          child: Text(
            'order id.$ordid',
            style: textStyle1,
          ),
        ),
      ],
    );
  }

  Widget colA(int i) {
    String date = transections[i].ordDate;
    String ordid = transections[i].ordId;
    String hospt = transections[i].hospitalName;
    int no = i + 1;
    return Container(
      width: (MediaQuery.of(context).size.width * 0.8),
      child: Column(
        children: <Widget>[
          Row(
            children: <Widget>[
              Text(
                'no. $no',
                style: textStyle4,
              ),
              SizedBox(width: 5.0),
              Text(
                'วันที่: $date',
                style: textStyle1,
              ),
              SizedBox(width: 10.0),
              Text(
                '#$ordid',
                style: textStyle2,
              ),
            ],
          ),
          Column(
            children: <Widget>[
              //Expanded(
              //child:
              Container(
                width: MediaQuery.of(context).size.width,
                child: Text(
                  hospt,
                  style: textStyle3,
                ),
              ),
              //),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // List<Widget> list = new List<Widget>();
    // list.add(new Text(transections[0].ordDate));
    // list.add(new Text(transections[1].ordDate));

    // return new Row(children: list);
  //     var length = 0;
  //     if(transections.length>0){length = transections.length;}
  //   return ListView.builder(
  //       itemCount: length,//transections.length,
  //       itemBuilder: (BuildContext buildContext, int i) {
  //         return Row(
  //           children: <Widget>[
  //             Text('วันที่: ' + transections[i].ordDate.toString() + '  #' + transections[i].ordId.toString())
  //           ],
  //         );
  //       });
    return ListView(
      children: 
      //<Widget>[
      transections.map((d){
        return 
        Card(child: 
          ListTile(
            title: Text(d.hospitalName,style: textStyle3,),
            subtitle: Text('วันที่: ' + d.ordDate + '  #' + d.ordId,style: textStyle4,),
            trailing: Text('data'),
          ),
        );
      }).toList(),

      
      // Card(child: 
      //   ListTile(
      //     title: Text(transections[0].hospitalName),
      //     subtitle: Text('วันที่: ' + transections[0].ordDate + '  #' + transections[0].ordId),
      //     trailing: Text('data'),
      //   ),
      // ),

      // Card(child: 
      //   ListTile(
      //     title: Text(transections[1].hospitalName),
      //     subtitle: Text('วันที่: ' + transections[1].ordDate + '  #' + transections[1].ordId),
      //     trailing: Text('data'),
      //   ),
      // ),

    //],
    );

  }










}
