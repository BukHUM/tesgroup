import 'package:flutter/material.dart';
import 'firstweight.hospital.controller.dart';

class FirstWeightHospital extends StatefulWidget {
  final String dataType;
  final String zoneid;
  FirstWeightHospital({Key key, @required this.dataType,this.zoneid}) : super(key: key);

  @override
  _FirstWeightHospitalState createState() => _FirstWeightHospitalState();
}



class _FirstWeightHospitalState extends State<FirstWeightHospital> {
  FirstWeightHospitalController contrl = new FirstWeightHospitalController();
  String dataType;
  String txtTitleAppBar = 'เลือกหน่วยงาน-เจ้าของถังมูลฝอย';

  void initState() {
    dataType = widget.dataType;
    if(dataType=='onsite'){txtTitleAppBar = 'เลือกสายงานที่ใช้ถัง';}

    new Future.delayed(const Duration(milliseconds: 10),getDATA);
    super.initState();
  }

  void getDATA(){
    if(dataType=='hos'){getHospitals();}
    if(dataType=='onsite'){getDataOnSite();}
  }

  void getHospitals(){
    contrl.host = List();
    contrl.getHospitalALL(context, setState, "",widget.zoneid);
  }
  void getDataOnSite(){
    contrl.host = List();
    contrl.getDataOnSite(context, setState, "",widget.zoneid);
  }



  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _onWillPop,
      child: Scaffold(
        appBar: AppBar(
          title: Text(txtTitleAppBar),
          centerTitle: true,
          actions: [

          ],
        ),
        body: 
          Container(
                  child: Column(
                    children: <Widget>[
                      Padding(
                        padding: const EdgeInsets.all(8.0),
                        child: TextField(
                          onChanged: (value) {
                            contrl.filterSearchResults(context, setState, value);
                          },
                          controller: contrl.editingController,
                          decoration: InputDecoration(
                              labelText: "Search",
                              hintText: "Search",
                              prefixIcon: Icon(Icons.search),
                              border: OutlineInputBorder(
                                  borderRadius: BorderRadius.all(Radius.circular(25.0)))),
                        ),
                      ),
                      Expanded(
                        child: ListView.builder(
                          shrinkWrap: true,
                          itemCount: contrl.host.length,
                          itemBuilder: (context, index) {
                            return 
                            Container(alignment: Alignment.centerLeft, 
                            child: FlatButton(onPressed: () {
                              // print(contrl.host[index].hospital_name);
                              Navigator.pop(context, contrl.host[index]);
                            }, 
                            child: Text('${contrl.host[index].hospitalname}'),)
                            );
                          },
                        ),
                      ),
                    ],
                  ),
                ),
        )
      );
  }

  






  Future<bool> _onWillPop() async {
    // FirstWeightHospitalModel host = new FirstWeightHospitalModel();
    // host.id = "";
    // host.hospital_name = "";
    Navigator.pop(context, null);
    return true;
  }



}