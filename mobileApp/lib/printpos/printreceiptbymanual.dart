import 'package:flutter/material.dart';

class PrintReceiptByManual extends StatefulWidget {
  final String hosID;
  PrintReceiptByManual(this.hosID);
  @override
  _PrintMNState createState() => _PrintMNState();
}

class _PrintMNState extends State<PrintReceiptByManual> {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Print Receipt By Manual'),
      ),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.print,
              size: 64,
              color: Colors.grey,
            ),
            SizedBox(height: 16),
            Text(
              'Print functionality temporarily disabled',
              style: TextStyle(fontSize: 18),
            ),
            SizedBox(height: 8),
            Text(
              'Due to package compatibility issues',
              style: TextStyle(fontSize: 14, color: Colors.grey),
            ),
          ],
        ),
      ),
    );
  }
}