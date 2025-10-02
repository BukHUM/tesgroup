import 'package:flutter/material.dart';
import '../utils/services.dart';
import '../utils/models/transaction.model.dart';

class Transaction extends StatefulWidget {
  @override
  _TransactionState createState() => _TransactionState();
}

class _TransactionState extends State<Transaction> {
  List<TransactionModel> transactions = <TransactionModel>[];
  bool isLoading = false;
  String errorMessage = '';
  
  TextStyle textStyle1 = TextStyle(fontSize: 10.0);
  TextStyle textStyle2 = TextStyle(fontSize: 9.0, color: Colors.grey.shade400);
  TextStyle textStyle3 = TextStyle(fontSize: 14.0, color: Colors.green);
  TextStyle textStyle4 = TextStyle(fontSize: 9.0);

  @override
  void initState() {
    super.initState();
    fetchPostView();
  }

  Future<void> fetchPostView() async {
    setState(() {
      isLoading = true;
      errorMessage = '';
    });

    try {
      var param = {
        "where": "5", 
        "txt": "2020/05/04", 
        "uname": "123"
      };
      
      var response = await Services.postData(param, endpoint: '/transactions');
      
      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        
        if (responseData['fnsuccess'] == true) {
          List<dynamic> data = responseData['data'] ?? [];
          List<TransactionModel> _transactions = TransactionModel.fromJsonList(data);
          
          setState(() {
            transactions = _transactions;
            isLoading = false;
          });
        } else {
          setState(() {
            errorMessage = responseData['message'] ?? 'เกิดข้อผิดพลาดในการโหลดข้อมูล';
            isLoading = false;
          });
        }
      } else {
        setState(() {
          errorMessage = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้';
          isLoading = false;
        });
      }
    } catch (e) {
      setState(() {
        errorMessage = Services.handleError(e);
        isLoading = false;
      });
    }
  }

  Widget colOrderID(int i) {
    String ordid = '000000000000000' + (transactions[i].ordId ?? '');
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
    String date = transactions[i].ordDate ?? '';
    String ordid = transactions[i].ordId ?? '';
    String hospt = transactions[i].hospitalName ?? '';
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

  Widget buildTransactionList() {
    if (isLoading) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            CircularProgressIndicator(),
            SizedBox(height: 16),
            Text('กำลังโหลดข้อมูล...'),
          ],
        ),
      );
    }

    if (errorMessage.isNotEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.error_outline, size: 64, color: Colors.red),
            SizedBox(height: 16),
            Text(
              errorMessage,
              style: TextStyle(fontSize: 16, color: Colors.red),
              textAlign: TextAlign.center,
            ),
            SizedBox(height: 16),
            ElevatedButton(
              onPressed: fetchPostView,
              child: Text('ลองใหม่'),
            ),
          ],
        ),
      );
    }

    if (transactions.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.inbox, size: 64, color: Colors.grey),
            SizedBox(height: 16),
            Text(
              'ไม่มีข้อมูล',
              style: TextStyle(fontSize: 16, color: Colors.grey),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: fetchPostView,
      child: ListView.builder(
        itemCount: transactions.length,
        itemBuilder: (context, index) {
          final transaction = transactions[index];
          return Card(
            margin: EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            child: ListTile(
              leading: CircleAvatar(
                backgroundColor: Colors.green,
                child: Icon(Icons.local_hospital, color: Colors.white),
              ),
              title: Text(
                transaction.hospitalName ?? 'ไม่ระบุโรงพยาบาล',
                style: textStyle3,
              ),
              subtitle: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(height: 4),
                  Text(
                    'วันที่: ${transaction.ordDate ?? 'ไม่ระบุ'}',
                    style: textStyle4,
                  ),
                  Text(
                    'หมายเลข: ${transaction.ordId ?? 'ไม่ระบุ'}',
                    style: textStyle2,
                  ),
                  if (transaction.facName != null)
                    Text(
                      'โรงงาน: ${transaction.facName}',
                      style: textStyle2,
                    ),
                ],
              ),
              trailing: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.arrow_forward_ios, size: 16),
                  Text(
                    'Enter',
                    style: TextStyle(fontSize: 10),
                  ),
                ],
              ),
              onTap: () {
                Services.showToast('คลิกที่รายการ: ${transaction.ordId}');
              },
            ),
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('รายการ Transaction'),
        backgroundColor: Colors.green,
        foregroundColor: Colors.white,
      ),
      body: buildTransactionList(),
      floatingActionButton: FloatingActionButton(
        onPressed: fetchPostView,
        child: Icon(Icons.refresh),
        backgroundColor: Colors.green,
        foregroundColor: Colors.white,
      ),
    );
  }










}
