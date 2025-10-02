import 'package:flutter/material.dart';

class PrintReceipt extends StatefulWidget {
  final List<Map<String, dynamic>> data;
  PrintReceipt(this.data);
  @override
  _PrintState createState() => _PrintState();
}

class _PrintState extends State<PrintReceipt> {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Print Receipt'),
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