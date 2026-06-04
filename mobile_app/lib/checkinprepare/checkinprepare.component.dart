import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_component_actions.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_component_tables.dart';

class CheckInPrepareComponent
    with CheckInPrepareComponentTables, CheckInPrepareComponentActions {
  CheckInPrepareComponent();

  String? selectfacID;

  static const double scanActionBarHeight =
      CheckInPrepareComponentActions.scanActionBarHeight;

  Widget selectFactory(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    return buildFactoryDropdown(
      contrl,
      setState,
      context,
      selectfacID: selectfacID,
      onFactoryChanged: (facID) {
        setState(() => selectfacID = facID);
      },
    );
  }
}
