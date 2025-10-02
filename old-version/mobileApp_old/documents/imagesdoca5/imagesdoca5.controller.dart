import 'dart:convert';
import 'package:esys_flutter_share/esys_flutter_share.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:http/http.dart' as http;

class ImageDocA5Controller {
  String docno;
  String docname;
  List<DocA5URL> doca5 = List();

  getData(context,setState) async {
    Services().loadingService(context).show();
    // Services().alertOK(context, 'test', 'Load!!!');
    // var host2 = '';
    var hostA5 = '';
    
    // var host = '';
    // await Services().getGlobalVariable(Services().keyAPI).then((value) async {
    //   var arr = value.split(' ');
    //   var vdns = arr[1]+'';
    //   host = 'http://'+arr[0]+'';
    //   if(vdns=='dns'){
    //     host += Services().dns;
    //   }else{
    //     host += '.ngrok.io';
    //   }
    //   // host2 = host + '/wwwAPI/';
    //   hostA5 = host + '/eqmPDF/';
    // });

    await Services().getwwwAPI().then((value) {
      hostA5 = value + '/'+Services().eqmPDF+'/';
    });

    String url = hostA5 + "DocA5/?no="+docno+"&doc="+docname;
    // print(url);
    try {
      var res = await http.get(url);
      await Future.delayed(const Duration(milliseconds: 250), (){
        Services().loadingService(context).hide().then((value) {
          // print(res.body);
          fetchData(res.body,context,setState);
        });
      });
      // print(res.body);
    } catch (e) {
      Services().loadingService(context).hide().then((value) {
        Services().alertOK(context, 'เอกสารผิดพลาด!!!', 'เอกสารเกิดผิดพลาด !!!' + e.toString());
      });
    }


  }

  fetchData(String res,context,setState){
    var data = jsonDecode(res); 
    doca5.clear();
    for (var item in data) {
      DocA5URL tmp = new DocA5URL();
      tmp.url = item["URL"];
      tmp.doc = item["DOC"];
      setState(() {
        doca5.add(tmp);
      });      
    }
  }

  sendimagetoexternal(int index) async{
    String url = doca5[index].url;
    await Share.file('TES.GROUP', "TESGROUP.png", base64Decode(url), 'image/png');  
  }




}



class DocA5URL{
  String url;
  String doc;
}