import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

class CaptureBinComponent {
  Widget boxImage(context, setState, contrl, File? file, int no) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => contrl.getImageMobile(context, setState, no),
        child: Center(
          child: Container(
            width: 320,
            height: 320,
            decoration: BoxDecoration(
              color: AppTheme.gray200,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(color: AppTheme.gray300),
            ),
            child: Center(child: dispIMG(context, contrl, file, no)),
          ),
        ),
      ),
    );
  }

  Widget dispIMG(context, contrl, File? file, int no) {
    if (file == null) {
      final List<String> urlIMG = contrl.urlIMG;
      final int slot = no - 1;
      if (slot < 0 ||
          slot >= urlIMG.length ||
          urlIMG[slot].isEmpty) {
        return Text('ภาพที่ $no', style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray600));
      }
      return Stack(
        children: <Widget>[
          Image.network(
            urlIMG[slot],
            fit: BoxFit.cover,
          ),
          Positioned(
            bottom: 0,
            child: Container(
              width: 320,
              alignment: Alignment.center,
              padding: const EdgeInsets.fromLTRB(0, 10, 0, 10),
              color: const Color.fromRGBO(0, 0, 0, 0.30),
              child: Text('ภาพที่ $no', style: AppTheme.prompt(color: Colors.white)),
            ),
          ),
        ],
      );
    }
    return Stack(
      children: <Widget>[
        Image.file(
          file,
          fit: BoxFit.cover,
        ),
        Positioned(
          bottom: 0,
          child: Container(
            width: 320,
            alignment: Alignment.center,
            padding: const EdgeInsets.fromLTRB(0, 10, 0, 10),
            color: const Color.fromRGBO(0, 0, 0, 0.30),
            child: Text('ภาพที่ $no', style: AppTheme.prompt(color: Colors.white)),
          ),
        ),
      ],
    );
  }
}
