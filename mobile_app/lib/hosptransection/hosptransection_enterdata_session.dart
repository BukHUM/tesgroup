import 'package:flutter/material.dart';
import 'package:flutterapp/hosptransection/hosptransection.model.dart';
/// Form + list state for manual weight entry screen.
class HosptransectionEnterDataSession {
  final TextEditingController fieldQrcode = TextEditingController();
  final TextEditingController fieldWeight = TextEditingController();
  final TextEditingController fieldMoveTo = TextEditingController(text: 'car');

  List<HospTransectionModel> datas = <HospTransectionModel>[];
  bool isSaving = false;

  void dispose() {
    fieldQrcode.dispose();
    fieldWeight.dispose();
    fieldMoveTo.dispose();
  }
}
