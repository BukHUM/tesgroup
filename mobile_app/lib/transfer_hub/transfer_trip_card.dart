import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_actions.dart';
import 'package:flutterapp/transfer_hub/transfer_trip_format.dart';

/// การ์ดเที่ยวส่งต่อในรายการ — สไตล์เดียวกับรายการหน้าลาน/รายการเก็บขน
/// แตะการ์ดเพื่อดูรายละเอียด; ปุ่มด้านล่างเป็นขั้นตอนถัดไปของคนขับ
class TransferTripCard extends StatelessWidget {
  const TransferTripCard({
    super.key,
    required this.trip,
    required this.onOpen,
    required this.onAction,
    this.busy = false,
  });

  final Map<String, dynamic> trip;
  final VoidCallback onOpen;
  final void Function(TransferTripAction action) onAction;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final style = tripStatusStyle(trip);
    final items = tripItems(trip);
    final finished = tripIsFinished(trip);
    final awaiting = tripAwaitingFactoryApproval(trip);
    final action = TransferTripActions.primaryAction(trip);
    final destination = '${trip['destination'] ?? ''}'.trim();
    final driver = '${trip['driver_name'] ?? ''}'.trim();
    final visit = trip['factory_visit'];
    final visitNet = visit is Map ? visit['net_weight_kg'] : null;
    final weighedKg = trip['non_total_kg'] ?? visitNet;
    final weight = (finished || awaiting) && weighedKg != null
        ? 'ชั่งได้ ${formatTripKg(weighedKg)}'
        : formatTripKg(trip['manifest_total_kg'] ?? tripItemsKg(trip));

    return Material(
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(10),
        side: const BorderSide(color: AppHomeColors.ink200),
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          InkWell(
            onTap: onOpen,
            child: Padding(
              padding: const EdgeInsets.all(AppTheme.gapXl),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(
                          '${trip['trip_label'] ?? '#${trip['shipment_id']}'}',
                          style: AppTheme.prompt(
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                            color: finished
                                ? AppHomeColors.ink600
                                : AppHomeColors.ink900,
                          ),
                        ),
                      ),
                      const SizedBox(width: AppTheme.gapMd),
                      Flexible(child: TripStatusChip(style: style)),
                    ],
                  ),
                  const SizedBox(height: AppTheme.gapMd),
                  _line(
                    Icons.factory_outlined,
                    destination.isEmpty
                        ? 'ยังไม่ระบุโรงกำจัดปลายทาง'
                        : destination,
                    strong: true,
                  ),
                  _line(Icons.local_shipping_outlined, tripCarsText(trip)),
                  if (driver.isNotEmpty)
                    _line(Icons.person_outline, 'ทีมงาน $driver'),
                  const SizedBox(height: AppTheme.gapMd),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          '${items.length} รายการ · $weight',
                          style: AppTheme.prompt(
                            fontSize: 13,
                            color: AppHomeColors.ink500,
                          ),
                        ),
                      ),
                      Flexible(
                        child: Text(
                          'ดูรายละเอียด',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.prompt(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: AppHomeColors.primary,
                          ),
                        ),
                      ),
                      const Icon(
                        Icons.chevron_right_rounded,
                        size: 18,
                        color: AppHomeColors.primary,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          if (action != null)
            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppTheme.gapXl,
                0,
                AppTheme.gapXl,
                AppTheme.gapXl,
              ),
              child: TripActionButton(
                action: action,
                busy: busy,
                onPressed: () => onAction(action),
              ),
            ),
        ],
      ),
    );
  }

  Widget _line(IconData icon, String text, {bool strong = false}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 2),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 2),
            child: Icon(icon, size: 16, color: AppHomeColors.ink500),
          ),
          const SizedBox(width: 6),
          Expanded(
            child: Text(
              text,
              style: AppTheme.prompt(
                fontSize: 14,
                fontWeight: strong ? FontWeight.w600 : FontWeight.w400,
                color: AppHomeColors.ink900,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class TripStatusChip extends StatelessWidget {
  const TripStatusChip({super.key, required this.style});

  final TripStatusStyle style;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
      decoration: BoxDecoration(
        color: style.background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        style.label,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: AppTheme.prompt(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          color: style.foreground,
        ),
      ),
    );
  }
}

class TripActionButton extends StatelessWidget {
  const TripActionButton({
    super.key,
    required this.action,
    required this.onPressed,
    this.busy = false,
  });

  final TransferTripAction action;
  final VoidCallback onPressed;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    return FilledButton.icon(
      onPressed: busy ? null : onPressed,
      icon: busy
          ? const SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(strokeWidth: 2),
            )
          : Icon(action.icon, size: 20),
      label: Text(action.label),
      style: FilledButton.styleFrom(
        backgroundColor: action.background,
        foregroundColor: Colors.white,
        minimumSize: const Size(double.infinity, 48),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppTheme.radiusSm),
        ),
        textStyle: AppTheme.prompt(fontSize: 15, fontWeight: FontWeight.w600),
      ),
    );
  }
}
