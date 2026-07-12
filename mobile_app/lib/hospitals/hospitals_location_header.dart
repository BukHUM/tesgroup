import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// Search-radius options for the collection list (km). `null` = show all.
const List<double?> kHospitalSearchRadiusOptions = [
  10,
  25,
  50,
  100,
  null,
];

/// Sentinel for PopupMenu "show all" (Flutter menus handle null values poorly).
const double _kRadiusAllSentinel = -1;

String hospitalSearchRadiusLabel(double? km) {
  if (km == null) {
    return 'ทั้งหมด';
  }
  return '${km.toStringAsFixed(0)} กม.';
}

double _menuValueForRadius(double? km) => km ?? _kRadiusAllSentinel;

double? _radiusFromMenuValue(double value) =>
    value < 0 ? null : value;

/// Location card + radius control (matches collection-list UX mockup).
class HospitalsLocationHeader extends StatelessWidget {
  const HospitalsLocationHeader({
    super.key,
    required this.locationLabel,
    required this.locationReady,
    required this.searchRadiusKm,
    required this.onRadiusChanged,
    this.onRefreshLocation,
    this.loadingLocation = false,
  });

  final String locationLabel;
  final bool locationReady;
  final double? searchRadiusKm;
  final ValueChanged<double?> onRadiusChanged;
  final VoidCallback? onRefreshLocation;
  final bool loadingLocation;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Material(
            color: Colors.white,
            elevation: 0,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              side: const BorderSide(color: AppTheme.gray200),
            ),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              child: Row(
                children: [
                  Expanded(
                    child: InkWell(
                      onTap: onRefreshLocation,
                      borderRadius: BorderRadius.circular(AppTheme.radiusSm),
                      child: Row(
                        children: [
                          Container(
                            width: 36,
                            height: 36,
                            decoration: BoxDecoration(
                              color: AppTheme.warningContainer,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: loadingLocation
                                ? const Padding(
                                    padding: EdgeInsets.all(9),
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: AppTheme.warningDark,
                                    ),
                                  )
                                : const Icon(
                                    Icons.location_on_rounded,
                                    color: AppTheme.warningDark,
                                    size: 22,
                                  ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'ตำแหน่งของคุณ',
                                  style: GoogleFonts.prompt(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w500,
                                    color: AppTheme.gray500,
                                    height: 1.1,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  locationLabel,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: GoogleFonts.prompt(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                    color: locationReady
                                        ? AppTheme.gray800
                                        : AppTheme.gray500,
                                    height: 1.2,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  Container(
                    width: 1,
                    height: 40,
                    margin: const EdgeInsets.symmetric(horizontal: 10),
                    color: AppTheme.gray200,
                  ),
                  PopupMenuButton<double>(
                    initialValue: _menuValueForRadius(searchRadiusKm),
                    tooltip: 'รัศมีค้นหา',
                    onSelected: (value) =>
                        onRadiusChanged(_radiusFromMenuValue(value)),
                    offset: const Offset(0, 40),
                    itemBuilder: (context) {
                      return [
                        for (final option in kHospitalSearchRadiusOptions)
                          PopupMenuItem<double>(
                            value: _menuValueForRadius(option),
                            child: Text(
                              hospitalSearchRadiusLabel(option),
                              style: GoogleFonts.prompt(
                                fontSize: 13,
                                fontWeight: option == searchRadiusKm
                                    ? FontWeight.w600
                                    : FontWeight.w500,
                                color: option == searchRadiusKm
                                    ? AppTheme.primary700
                                    : AppTheme.gray800,
                              ),
                            ),
                          ),
                      ];
                    },
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Text(
                          'รัศมีค้นหา',
                          style: GoogleFonts.prompt(
                            fontSize: 11,
                            fontWeight: FontWeight.w500,
                            color: AppTheme.gray500,
                            height: 1.1,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              hospitalSearchRadiusLabel(searchRadiusKm),
                              style: GoogleFonts.prompt(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.gray800,
                              ),
                            ),
                            const Icon(
                              Icons.keyboard_arrow_down_rounded,
                              size: 20,
                              color: AppTheme.gray600,
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
