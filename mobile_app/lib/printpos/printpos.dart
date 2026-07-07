import 'package:flutter/material.dart';
import 'package:flutterapp/printpos/printreceipt.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
// import 'print_sample.dart';

class PrintPOS extends StatelessWidget {
  //
  /// Example Data
  final List<Map<String, dynamic>> data = [
    {
      'title': 'Produk 1',
      'price': 10000,
      'qty': 2,
      'total_price': 20000,
      'docno': '867',
    },
    {
      'title': 'Produk 2',
      'price': 20000,
      'qty': 2,
      'total_price': 40000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },
    {
      'title': 'Produk 3',
      'price': 12000,
      'qty': 1,
      'total_price': 12000,
    },

  ];

  PrintPOS({super.key});

  @override
  Widget build(BuildContext context) {
    int total = 0;

    for (var i = 0; i < data.length; i++) {
      total += data[i]['total_price'] as int;
    }

    return TesScreenScaffold(
      title: 'Thermal Printer',
      onRefresh: () async {},
      body: Column(
        children: <Widget>[
          Expanded(
            child: ListView.builder(
              physics: tesRefreshScrollPhysics,
              itemCount: data.length,
              itemBuilder: (c, i) {
                return ListTile(
                  title: Text(data[i]['title']),
                  subtitle: Text('Rp ${data[i]['price']} x ${data[i]['qty']}'),
                  trailing: Text('Rp ${data[i]['total_price']}'),
                );
              },
            ),
          ),
          Container(
            color: AppTheme.gray200,
            padding: const EdgeInsets.all(20),
            child: Row(
              children: <Widget>[
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      'Total :',
                      style: AppTheme.prompt(fontWeight: FontWeight.w700),
                    ),
                    Text(
                      'Rp $total :',
                      style: AppTheme.prompt(fontWeight: FontWeight.w700),
                    )
                  ],
                ),
                const SizedBox(width: 20),
                Expanded(
                  child: FilledButton(
                    onPressed: () {
                      Navigator.push(context,
                          MaterialPageRoute(builder: (_) => PrintReceipt(data)));
                    },
                    child: const Text('Print'),
                  ),
                )
              ],
            ),
          )
        ],
      ),
    );
  }
}