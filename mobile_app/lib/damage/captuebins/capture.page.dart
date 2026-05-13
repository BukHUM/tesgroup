import 'package:flutter/material.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'capture.component.dart';
import 'capture.controller.dart';

class CaptureBinPage extends StatefulWidget {
  final String qrcode;
  final String qrid;
  const CaptureBinPage({super.key, required this.qrcode, required this.qrid});

  @override
  State<CaptureBinPage> createState() => _CaptureBinPageState();
}

class _CaptureBinPageState extends State<CaptureBinPage> {
  final CaptureBinController contrl = CaptureBinController();
  final CaptureBinComponent compnt = CaptureBinComponent();

  @override
  void initState() {
    super.initState();
    contrl.qrid = widget.qrid;
    contrl.qrcode = widget.qrcode;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      contrl.getImageServer(context, setState);
    });
  }

  @override
  void dispose() {
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ภาพถ่ายถัง #${widget.qrcode}',
      actions: [
        IconButton(
          tooltip: 'โหลดรูปจากเซิร์ฟเวอร์',
          icon: const Icon(Icons.refresh),
          onPressed: () {
            contrl.getImageServer(context, setState);
          },
        ),
        IconButton(
          tooltip: 'หน้าทดสอบกล้อง',
          icon: const Icon(Icons.camera_alt_outlined),
          onPressed: () {
            contrl.gotoOpenCameraPage(context, '', setState);
          },
        ),
      ],
      body: Column(
        children: <Widget>[
          Expanded(
            child: ListView(
              children: <Widget>[
                const SizedBox(height: 24),
                compnt.boxImage(context, setState, contrl, contrl.img1, 1),
                const SizedBox(height: 24),
                compnt.boxImage(context, setState, contrl, contrl.img2, 2),
                const SizedBox(height: 24),
                compnt.boxImage(context, setState, contrl, contrl.img3, 3),
                const SizedBox(height: 24),
                compnt.boxImage(context, setState, contrl, contrl.img4, 4),
                const SizedBox(height: 24),
                compnt.boxImage(context, setState, contrl, contrl.img5, 5),
                const SizedBox(height: 24),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
