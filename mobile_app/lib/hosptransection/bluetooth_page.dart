import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/bluetooth_services.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class BluetoothMyPage extends StatefulWidget {
  const BluetoothMyPage({super.key});

  @override
  State<BluetoothMyPage> createState() => _BluetoothMyPageState();
}

class _BluetoothMyPageState extends State<BluetoothMyPage> {
  final BluetoothServices btSevices = BluetoothServices();
  bool _disposed = false;

  @override
  void initState() {
    super.initState();
    btSevices.initState(context);
    _pollBluetoothInput();
  }

  void _pollBluetoothInput() {
    if (_disposed) return;
    if (btSevices.stringData != '') {
      appDebugLog('bluetooth: ${btSevices.stringData}');
      btSevices.stringData = '';
    }
    Future.delayed(const Duration(milliseconds: 250), _pollBluetoothInput);
  }

  @override
  void dispose() {
    _disposed = true;
    appDebugLog('dispose');
    btSevices.connection?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'Bluetooth',
      onRefresh: () async => setState(() {}),
      body: ListView(
        physics: tesRefreshScrollPhysics,
        padding: const EdgeInsets.all(AppTheme.screenPaddingH),
        children: <Widget>[
          FilledButton(
            onPressed: () => debugPrint(btSevices.stringData),
            child: const Text('Print Result'),
          ),
          const SizedBox(height: AppTheme.gapMd),
          OutlinedButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('DISCONNECT'),
          ),
        ],
      ),
    );
  }
}
