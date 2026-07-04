import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// Preview cards for TES / HOS / FAC signatures (order depends on flow type).
class SignaturePreviewList extends StatelessWidget {
  const SignaturePreviewList({
    super.key,
    required this.signatueType,
    required this.dataImageTES,
    required this.dataImageHOS,
    required this.dataImageFAC,
  });

  final String signatueType;
  final Uint8List dataImageTES;
  final Uint8List dataImageHOS;
  final Uint8List dataImageFAC;

  static String typeDisplayName(String signatueType) {
    if (signatueType == 'tes') return 'พนักงานขับรถ.TES';
    if (signatueType == 'hos') return 'เจ้าหน้าที่โรงพยาบาล';
    if (signatueType == 'fac') return 'เจ้าหน้าที่โรงกำจัด';
    return '';
  }

  @override
  Widget build(BuildContext context) {
    if (signatueType == 'tes') return _byTES(context);
    if (signatueType == 'hos') return _byHOS(context);
    if (signatueType == 'fac') return _byFAC(context);
    return const SizedBox.shrink();
  }

  Widget _section(String title, Widget card) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(0, 5, 0, 5),
          child: Text(title, textAlign: TextAlign.center),
        ),
        Card(child: card),
      ],
    );
  }

  Widget _signImage(BuildContext context, String signType) {
    Uint8List dataImage = Uint8List(0);
    Color color = Colors.grey.shade100;
    if (signType == 'tes') {
      dataImage = dataImageTES;
      color = AppTheme.primaryContainer;
    }
    if (signType == 'hos') {
      dataImage = dataImageHOS;
      color = const Color(0xFFFFF7ED);
    }
    if (signType == 'fac') {
      dataImage = dataImageFAC;
      color = AppTheme.gray200;
    }

    return Container(
      color: color,
      height: MediaQuery.of(context).size.height / 7,
      padding: const EdgeInsets.all(15),
      width: MediaQuery.of(context).size.width,
      child: dataImage.isEmpty
          ? Center(
              child: Text(
                'ยังไม่มีลายเซ็น',
                style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray500),
              ),
            )
          : Image.memory(dataImage),
    );
  }

  Widget _byTES(BuildContext context) {
    return Column(
      children: [
        _section('ลายเซ็นต์ พนักงานขับรถ.TES', _signImage(context, 'tes')),
        _section('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล', _signImage(context, 'hos')),
        _section(
          'ลายเซ็นต์ เจ้าหน้าที่โรงกำจัดมูลฝอย',
          _signImage(context, 'fac'),
        ),
      ],
    );
  }

  Widget _byHOS(BuildContext context) {
    return Column(
      children: [
        _section('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล', _signImage(context, 'hos')),
        _section('ลายเซ็นต์ พนักงานขับรถ.TES', _signImage(context, 'tes')),
        _section(
          'ลายเซ็นต์ เจ้าหน้าที่โรงกำจัดมูลฝอย',
          _signImage(context, 'fac'),
        ),
      ],
    );
  }

  Widget _byFAC(BuildContext context) {
    return Column(
      children: [
        _section(
          'ลายเซ็นต์ เจ้าหน้าที่โรงกำจัดมูลฝอย',
          _signImage(context, 'fac'),
        ),
        _section('ลายเซ็นต์ พนักงานขับรถ.TES', _signImage(context, 'tes')),
        _section('ลายเซ็นต์ เจ้าหน้าที่โรงพยาบาล', _signImage(context, 'hos')),
      ],
    );
  }
}
