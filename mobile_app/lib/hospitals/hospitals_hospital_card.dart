import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospital_collection_action_state.dart';
import 'package:flutterapp/hospitals/hospital_collection_detail_actions.dart';
import 'package:flutterapp/hospitals/hospital_collection_status_visual.dart';
import 'package:flutterapp/hospitals/hospital_list_order.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hospitals/hospitals_hub_list_ui.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

typedef HospitalCardAction = Future<void> Function(HospitalsModel d);

/// Expansion card for one hospital row on the collection list.
class HospitalsHospitalCard extends StatelessWidget {
  const HospitalsHospitalCard({
    super.key,
    required this.model,
    required this.bypassProximity,
    this.readOnlyMonitor = false,
    this.allowFinishedReview = false,
    this.allowFinishedReprint = false,
    required this.onStartDeparture,
    required this.onCheckIn,
    required this.onCheckOut,
    required this.onOpenMap,
    required this.onUnload,
    required this.onCollect,
    required this.onReprint,
    this.onCancelStateChanged,
    this.activeDepartureTransactionId,
    this.selectionMode = false,
    this.selected = false,
    this.onSelectionChanged,
    this.distanceKm,
  });

  final HospitalsModel model;
  final bool bypassProximity;
  final bool readOnlyMonitor;
  final bool allowFinishedReview;
  final bool allowFinishedReprint;
  final String? activeDepartureTransactionId;
  final bool selectionMode;
  final bool selected;
  final ValueChanged<bool>? onSelectionChanged;
  final HospitalCardAction onStartDeparture;
  final HospitalCardAction onCheckIn;
  final HospitalCardAction onCheckOut;
  final HospitalCardAction onOpenMap;
  final HospitalCardAction onUnload;
  final HospitalCardAction onCollect;
  final HospitalCardAction onReprint;
  final VoidCallback? onCancelStateChanged;
  final double? distanceKm;

  Widget _distanceBadge() {
    if (distanceKm == null) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.only(left: 8, top: 2),
      child: Text(
        formatHospitalDistanceKm(distanceKm!),
        style: GoogleFonts.prompt(
          fontSize: 13,
          fontWeight: FontWeight.w700,
          color: AppTheme.success,
          height: 1.1,
        ),
      ),
    );
  }

  Widget _titleColumn(HospitalsModel d, HospitalCollectionStatusVisual visual) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                d.hospitalname,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.prompt(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.gray800,
                  height: 1.2,
                ),
              ),
              if (visual.showStatusChip) ...[
                const SizedBox(height: 2),
                HospitalCollectionStatusChip(visual: visual),
              ],
              const SizedBox(height: 2),
              HospitalsHubListUi.transactionMeta(d),
              if (visual.showStepRow)
                HospitalCollectionStatusStepRow(steps: visual.steps),
            ],
          ),
        ),
        _distanceBadge(),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final d = model;
    final visual = HospitalCollectionStatusVisual.forModel(d);

    if (selectionMode) {
      return Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppTheme.screenPaddingH,
          vertical: 3,
        ),
        child: Material(
          color: selected ? AppTheme.primary50 : Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
            side: BorderSide(
              color: selected ? AppTheme.primary400 : visual.borderColor,
              width: selected ? 1.5 : 1,
            ),
          ),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: () => onSelectionChanged?.call(!selected),
            child: DecoratedBox(
              decoration: BoxDecoration(
                border: Border(
                  left: BorderSide(color: visual.accentColor, width: 4),
                ),
              ),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(4, 8, 8, 8),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Checkbox(
                      value: selected,
                      materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      visualDensity: VisualDensity.compact,
                      activeColor: AppTheme.primary600,
                      onChanged: onSelectionChanged == null
                          ? null
                          : (v) => onSelectionChanged!(v ?? false),
                    ),
                    Expanded(child: _titleColumn(d, visual)),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    }

    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppTheme.screenPaddingH,
        vertical: 3,
      ),
      child: Material(
        color: Colors.white,
        elevation: 0,
        shadowColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          side: BorderSide(color: visual.borderColor, width: 1),
        ),
        clipBehavior: Clip.antiAlias,
        child: DecoratedBox(
          decoration: BoxDecoration(
            border: Border(
              left: BorderSide(color: visual.accentColor, width: 4),
            ),
          ),
          child: Theme(
            data: Theme.of(context).copyWith(
              dividerColor: Colors.transparent,
              visualDensity: VisualDensity.compact,
            ),
            child: ExpansionTile(
              enabled:
                  !readOnlyMonitor ||
                  (allowFinishedReprint &&
                      phaseFor(d) == HospitalCardActionPhase.legFinished),
              tilePadding: const EdgeInsets.fromLTRB(8, 4, 8, 4),
              childrenPadding: const EdgeInsets.fromLTRB(
                AppTheme.gapSm,
                0,
                AppTheme.gapSm,
                AppTheme.gapSm,
              ),
              leading: Padding(
                padding: const EdgeInsets.only(top: 2),
                child: HospitalCollectionStatusLeading(visual: visual),
              ),
              title: _titleColumn(d, visual),
              children:
                  readOnlyMonitor &&
                      !(allowFinishedReprint &&
                          phaseFor(d) == HospitalCardActionPhase.legFinished)
                  ? const <Widget>[]
                  : <Widget>[
                      HospitalCollectionDetailActions(
                        d: d,
                        bypassProximity: bypassProximity,
                        readOnlyMonitor: readOnlyMonitor,
                        allowFinishedReview: allowFinishedReview,
                        allowFinishedReprint: allowFinishedReprint,
                        activeDepartureTransactionId:
                            activeDepartureTransactionId,
                        onStartDeparture: () => onStartDeparture(d),
                        onCheckIn: () => onCheckIn(d),
                        onCheckOut: () => onCheckOut(d),
                        onOpenMap: () async => onOpenMap(d),
                        onUnload: () async => onUnload(d),
                        onCollect: () async => onCollect(d),
                        onReprint: () => onReprint(d),
                        onCancelStateChanged: onCancelStateChanged,
                      ),
                    ],
            ),
          ),
        ),
      ),
    );
  }
}
