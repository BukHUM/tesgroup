import 'package:flutter/material.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.comtroller.dart';
import 'package:flutterapp/checkinprepare/checkinprepare.model.dart';
import 'package:flutterapp/checkinprepare/checkinprepare_component_tables.dart';
import 'package:flutterapp/theme/app_theme.dart';

mixin CheckInPrepareComponentActions on CheckInPrepareComponentTables {
  static const double scanActionBarHeight = 88;

  Widget btnScanQrCheckIN(
    BuildContext context,
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
  ) {
    return SizedBox(
      height: scanActionBarHeight,
      width: double.infinity,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          onTap: () async {
            await contrl.scanQr(context, setState, 'checkin');
          },
          child: Ink(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              gradient: const LinearGradient(
                colors: AppGradients.scanQr,
              ),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Image.asset('images/qrcode.png', height: 28),
                  const SizedBox(width: 8),
                  Flexible(
                    child: Text(
                      'สแกนบัตรพนักงาน\nรถเก็บขน และ UPS',
                      textAlign: TextAlign.center,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                        height: 1.15,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget buildFactoryDropdown(
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
    BuildContext context, {
    required String? selectfacID,
    required void Function(String?) onFactoryChanged,
  }) {
    final List<SelectFactory> dt = contrl.dtFac;
    return Material(
      color: AppTheme.gray200,
      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8),
        child: DropdownButtonHideUnderline(
          child: DropdownButton<String>(
            isExpanded: true,
            hint: Text(
              'โปรดเลือกโรงกำจัด',
              style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray600),
            ),
            value: selectfacID ?? (contrl.facID.isNotEmpty ? contrl.facID : null),
            items: dt
                .map(
                  (SelectFactory value) => DropdownMenuItem<String>(
                    value: value.factoryid.toString(),
                    child: Text(
                      value.factoryname,
                      style: AppTheme.prompt(fontSize: 14),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                )
                .toList(),
            onChanged: (String? facID) {
              onFactoryChanged(facID);
              if (facID != null) {
                contrl.facID = facID;
                contrl.getDTchange(setState, context, facID);
              }
            },
          ),
        ),
      ),
    );
  }

  Widget btnScanQrBIN(
    BuildContext context,
    CheckInPrepareController contrl,
    void Function(VoidCallback) setState,
  ) {
    return SizedBox(
      height: scanActionBarHeight,
      width: double.infinity,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          onTap: () async {
            await contrl.scanQr(context, setState, 'tanktocar');
          },
          child: Ink(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              gradient: const LinearGradient(
                colors: AppGradients.scanBin,
              ),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Image.asset('images/qrcode.png', height: 28),
                  const SizedBox(width: 8),
                  Flexible(
                    child: Text(
                      'สแกนถัง (นำถังขึ้นรถ)\nทะเบียน: ${_carLabel(contrl)}',
                      textAlign: TextAlign.center,
                      maxLines: 3,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.prompt(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                        height: 1.15,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  String _carLabel(CheckInPrepareController contrl) {
    if (contrl.carNo.trim().isNotEmpty) {
      return contrl.carNo.trim();
    }
    if (contrl.carID.trim().isNotEmpty) {
      return 'สแกนรถแล้ว (#${contrl.carID})';
    }
    return 'ยังไม่สแกน — กดปุ่มซ้ายก่อน';
  }
}
