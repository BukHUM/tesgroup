import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

/// Hospital / on-site route picker — layout aligned with [ManualSearchPanel].
class FirstWeightHospitalPickerBody extends StatelessWidget {
  const FirstWeightHospitalPickerBody({
    super.key,
    required this.dataType,
    required this.isLoading,
    required this.items,
    required this.searchController,
    required this.onSearchChanged,
    required this.onItemTap,
  });

  final String dataType;
  final bool isLoading;
  final List<FirstWeightHospitalModel> items;
  final TextEditingController searchController;
  final void Function(String value) onSearchChanged;
  final void Function(FirstWeightHospitalModel item) onItemTap;

  bool get _isOnsite => dataType == 'onsite' || dataType == 'route';

  String get _infoMessage {
    if (_isOnsite) {
      return 'เลือกสายงานที่ใช้ถังกลุ่มนี้ — จากนั้นเลือกโรงพยาบาลในสายงาน';
    }
    return 'เลือกโรงพยาบาลเจ้าของถังมูลฝอยในสายงานที่เลือก';
  }

  String get _searchHint =>
      _isOnsite ? 'ค้นหาสายงาน / ภูมิภาค' : 'ค้นหาโรงพยาบาล';

  String _displayLabel(FirstWeightHospitalModel item) {
    if (_isOnsite) {
      final name = item.hospitalname.trim().isNotEmpty
          ? item.hospitalname.trim()
          : item.onsitename.trim();
      final region = item.onsitename.trim();
      if (region.isNotEmpty && region != name) {
        return 'สาย: $name · $region';
      }
      return 'สาย: $name';
    }
    return 'รพ: ${item.hospitalname.trim()}';
  }

  IconData get _itemIcon =>
      _isOnsite ? Icons.alt_route_rounded : Icons.local_hospital_outlined;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (isLoading && items.isEmpty)
          const Padding(
            padding: EdgeInsets.fromLTRB(
              AppTheme.screenPaddingH,
              AppTheme.gapMd,
              AppTheme.screenPaddingH,
              0,
            ),
            child: InlineLoadingBanner(message: 'กำลังโหลดรายการ…'),
          ),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
            AppTheme.screenPaddingH,
            0,
          ),
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              color: AppTheme.primary50,
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(
                color: AppTheme.primary200.withValues(alpha: 0.9),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.info_outline_rounded,
                  size: 20,
                  color: AppTheme.primary700,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    _infoMessage,
                    style: AppTheme.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.primary800,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
            AppTheme.screenPaddingH,
            AppTheme.gapMd,
          ),
          child: TextField(
            onChanged: onSearchChanged,
            controller: searchController,
            style: GoogleFonts.prompt(fontSize: 15),
            decoration: InputDecoration(
              labelText: 'ค้นหา',
              hintText: _searchHint,
              prefixIcon: const Icon(Icons.search_rounded),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
            ),
          ),
        ),
        if (!isLoading && items.isEmpty)
          Expanded(
            child: Center(
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: AppTheme.screenPaddingH,
                ),
                child: Text(
                  'ไม่พบรายการที่ค้นหา',
                  style: AppTheme.prompt(
                    fontSize: 14,
                    color: AppTheme.gray500,
                  ),
                  textAlign: TextAlign.center,
                ),
              ),
            ),
          )
        else
          Expanded(
            child: ListView.builder(
              physics: tesRefreshScrollPhysics,
              padding: const EdgeInsets.only(bottom: AppTheme.gapXl),
              itemCount: items.length,
              itemBuilder: (context, index) {
                final item = items[index];
                return TesListCard(
                  onTap: () => onItemTap(item),
                  child: Row(
                    children: [
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: AppTheme.primary100,
                          borderRadius:
                              BorderRadius.circular(AppTheme.radiusSm),
                        ),
                        child: Icon(
                          _itemIcon,
                          color: AppTheme.primary700,
                          size: 22,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          _displayLabel(item),
                          style: AppTheme.prompt(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      const Icon(
                        Icons.chevron_right_rounded,
                        color: AppTheme.gray400,
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
      ],
    );
  }
}
