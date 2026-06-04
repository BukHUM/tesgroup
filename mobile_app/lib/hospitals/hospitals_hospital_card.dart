import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_collection_detail_actions.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_hub_list_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

typedef HospitalCardAction = Future<void> Function(HospitalsModel d);

/// Expansion card for one hospital row on the collection list.
class HospitalsHospitalCard extends StatelessWidget {
  const HospitalsHospitalCard({
    super.key,
    required this.model,
    required this.bypassProximity,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
  });

  final HospitalsModel model;
  final bool bypassProximity;
  final HospitalCardAction onStartDeparture;
  final HospitalCardAction onCheckIn;
  final HospitalCardAction onCheckOut;
  final HospitalCardAction onOpenMap;
  final HospitalCardAction onUnload;
  final HospitalCardAction onCollect;

  @override
  Widget build(BuildContext context) {
    final d = model;
    return TesListCard(
      margin: const EdgeInsets.symmetric(
        horizontal: AppTheme.screenPaddingH,
        vertical: AppTheme.gapSm,
      ),
      padding: EdgeInsets.zero,
      child: Theme(
        data: Theme.of(context).copyWith(
          dividerColor: Colors.transparent,
        ),
        child: ExpansionTile(
          tilePadding: const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: AppTheme.gapSm,
          ),
          childrenPadding: const EdgeInsets.fromLTRB(
            AppTheme.gapMd,
            0,
            AppTheme.gapMd,
            AppTheme.gapMd,
          ),
          title: Text(
            d.hospitalname,
            style: GoogleFonts.prompt(
              fontSize: 16,
              fontWeight: FontWeight.w600,
              color: AppTheme.gray800,
            ),
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 4),
            child: Text(
              HospitalsHubListUi.transactionSubtitle(d),
              style: GoogleFonts.prompt(
                fontSize: 12,
                color: AppTheme.gray600,
              ),
            ),
          ),
          children: <Widget>[
            HospitalCollectionDetailActions(
              d: d,
              bypassProximity: bypassProximity,
              onStartDeparture: () => onStartDeparture(d),
              onCheckIn: () => onCheckIn(d),
              onCheckOut: () => onCheckOut(d),
              onOpenMap: () async => onOpenMap(d),
              onUnload: () async => onUnload(d),
              onCollect: () async => onCollect(d),
            ),
          ],
        ),
      ),
    );
  }
}
