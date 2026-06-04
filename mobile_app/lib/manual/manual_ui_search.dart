import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

import 'manual.controller.dart';

/// Search field + POS list for emergency manual entry.
class ManualSearchPanel extends StatelessWidget {
  const ManualSearchPanel({
    super.key,
    required this.contrl,
    required this.onSearchChanged,
    required this.onItemTap,
  });

  final ManualController contrl;
  final void Function(String value) onSearchChanged;
  final void Function(int index) onItemTap;

  static String dispName(ManualController contrl, int i) {
    if (contrl.allPOS[i].type == 'car') {
      return 'ทะเบียนรถ: ${contrl.allPOS[i].name}';
    }
    if (contrl.allPOS[i].type == 'hos') {
      return 'รพ: ${contrl.allPOS[i].name}';
    }
    if (contrl.allPOS[i].type == 'fac') {
      return 'ศูนย์: ${contrl.allPOS[i].name}';
    }
    if (contrl.allPOS[i].type == 'zon') {
      return 'สาย: ${contrl.allPOS[i].name}';
    }
    return '';
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: <Widget>[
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
              color: const Color(0xFFFEE2E2),
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(color: AppTheme.error.withValues(alpha: 0.45)),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.info_outline_rounded,
                  size: 20,
                  color: AppTheme.error,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'รอให้แม๊ก + อาร์ม เช็คขั้นตอนการทำงานหน้างาน',
                    style: AppTheme.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF991B1B),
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
            controller: contrl.editingController,
            style: GoogleFonts.prompt(fontSize: 15),
            decoration: InputDecoration(
              labelText: 'ค้นหา',
              hintText: 'ทะเบียนรถ / รพ. / ศูนย์ / สาย',
              prefixIcon: const Icon(Icons.search_rounded),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              ),
            ),
          ),
        ),
        Expanded(
          child: ListView.builder(
            padding: const EdgeInsets.only(bottom: AppTheme.gapXl),
            itemCount: contrl.allPOS.length,
            itemBuilder: (context, index) {
              return TesListCard(
                onTap: () => onItemTap(index),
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
                      child: const Icon(
                        Icons.local_shipping_outlined,
                        color: AppTheme.primary700,
                        size: 22,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Text(
                        dispName(contrl, index),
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
