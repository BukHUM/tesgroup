import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_component_actions.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_component_tables.dart';

class CheckInPrepareComponent
    with CheckInPrepareComponentTables, CheckInPrepareComponentActions {
  CheckInPrepareComponent();

  Widget selectFactory(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context,
  ) {
    return buildFactoryDropdown(
      contrl,
      setState,
      context,
      onFactoryChanged: (facID) {
        setState(() => contrl.facID = facID ?? '');
      },
      onReload: () async {
        await contrl.getdtFac(context, setState);
        contrl.ensureFactoryInDropdownList();
        setState(() {});
      },
    );
  }
}
