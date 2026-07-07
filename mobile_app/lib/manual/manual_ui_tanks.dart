import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

import 'manual.controller.dart';

/// Selected POS header + QR tank table for manual emergency flow.
class ManualTankPanel extends StatelessWidget {
  const ManualTankPanel({
    super.key,
    required this.contrl,
    required this.onBack,
    required this.onDeleteRow,
  });

  final ManualController contrl;
  final VoidCallback onBack;
  final void Function(int index) onDeleteRow;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Material(
          color: AppTheme.successContainer,
          child: InkWell(
            onTap: onBack,
            child: Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: AppTheme.screenPaddingH,
                vertical: 12,
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.arrow_back_rounded,
                    size: 20,
                    color: AppTheme.successDark,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'สำหรับ : ${contrl.dataName}',
                      style: AppTheme.prompt(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.successDark,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppTheme.screenPaddingH,
            AppTheme.gapLg,
            AppTheme.screenPaddingH,
            AppTheme.gapSm,
          ),
          child: Text(
            'คิวอาร์โค้ดที่ต้องการเปลี่ยนข้อมูล (${contrl.datas.length} ถัง)',
            style: AppTheme.prompt(
              fontSize: 15,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary700,
            ),
          ),
        ),
        _tableHeader(),
        const SizedBox(height: 4),
        Expanded(child: _listTank(context)),
      ],
    );
  }

  Widget _tableHeader() {
    final hdr = AppTheme.prompt(
      fontSize: 11,
      fontWeight: FontWeight.w600,
      color: AppTheme.gray600,
    );
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppTheme.screenPaddingH),
      child: Row(
        children: [
          SizedBox(
            width: 28,
            child: Text('#', style: hdr, textAlign: TextAlign.center),
          ),
          const SizedBox(width: 4),
          Expanded(flex: 3, child: Text('คิวอาร์โค้ด', style: hdr)),
          Expanded(
            flex: 2,
            child: Text('นน.ถัง', style: hdr, textAlign: TextAlign.right),
          ),
          Expanded(
            flex: 2,
            child: Text('นน.ขยะ', style: hdr, textAlign: TextAlign.right),
          ),
          Expanded(
            flex: 2,
            child: Text('รวม', style: hdr, textAlign: TextAlign.right),
          ),
          SizedBox(
            width: 44,
            child: Text('ลบ', style: hdr, textAlign: TextAlign.center),
          ),
        ],
      ),
    );
  }

  Widget _listTank(BuildContext context) {
    return ListView.builder(
      physics: tesRefreshScrollPhysics,
      padding: const EdgeInsets.only(bottom: 100),
      itemCount: contrl.datas.length,
      itemBuilder: (context, index) {
        final qid = contrl.datas[index].qid;
        final qr = contrl.getQrCodeInLocalStorage(qid);
        final tankW = contrl.getTankWeightInLocalStorage(qid);
        final wasteW = Services().fnnum(
          (double.parse(contrl.datas[index].wg) - double.parse(tankW)),
          2,
        );
        final totalW = Services().fnnum(
          Services().fnnum(double.parse(contrl.datas[index].wg), 2),
          2,
        );

        return TesListCard(
          margin: const EdgeInsets.symmetric(
            horizontal: AppTheme.screenPaddingH,
            vertical: 3,
          ),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          child: Row(
            children: [
              SizedBox(
                width: 28,
                child: Text(
                  '${index + 1}.',
                  style: AppTheme.prompt(fontSize: 11, color: AppTheme.gray600),
                  textAlign: TextAlign.center,
                ),
              ),
              Expanded(
                flex: 3,
                child: Text(qr, style: AppTheme.prompt(fontSize: 11)),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  tankW,
                  style: AppTheme.prompt(fontSize: 10),
                  textAlign: TextAlign.right,
                ),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  wasteW,
                  style: AppTheme.prompt(fontSize: 10),
                  textAlign: TextAlign.right,
                ),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  totalW,
                  style: AppTheme.prompt(fontSize: 10),
                  textAlign: TextAlign.right,
                ),
              ),
              SizedBox(
                width: 44,
                child: IconButton(
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                  icon: const Icon(
                    Icons.delete_outline_rounded,
                    color: AppTheme.error,
                    size: 22,
                  ),
                  onPressed: () {
                    Services()
                        .alertYesNo(
                          context,
                          'ลบรายการ!!!',
                          'ยืนยันลบคิวอาร์ #$qr ลบหรือไม่!!!',
                        )
                        .then((value) {
                      if (value != true) return;
                      if (!context.mounted) return;
                      onDeleteRow(index);
                    });
                  },
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}
