import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/scan_qr_bin.dart';
import 'package:flutterapp/signature/signature_image_utils.dart';
import 'package:flutterapp/signature/signature_preview.dart';
import 'package:flutterapp/signature/signature_save.dart';
import 'package:flutterapp/signature/signature_speed_dial.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_debug_log.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/inline_loading_banner.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:signature/signature.dart';

class SignaturePage extends StatefulWidget {
  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
  final String signatueType;
  const SignaturePage({
    super.key,
    required this.parameters,
    required this.signatueType,
    required this.resultTransectionEMP,
  });

  @override
  State<SignaturePage> createState() => _SignaturePageState();
}

class _SignaturePageState extends State<SignaturePage> {
  TextEditingController fieldSignName = TextEditingController();
  int _sign = 0;
  bool _isSaving = false;

  final SignatureController _controller = SignatureController(
    penStrokeWidth: 5,
    penColor: AppTheme.primary700,
    exportBackgroundColor: Colors.transparent,
  );

  Uint8List dataImageTES = Uint8List(0);
  Uint8List dataImageHOS = Uint8List(0);
  Uint8List dataImageFAC = Uint8List(0);

  double totalWasteWeight = 0;

  @override
  void initState() {
    super.initState();
    _controller.addListener(() {});
    Future.delayed(const Duration(milliseconds: 10), () => loadSignatureImages());
  }

  @override
  Widget build(BuildContext context) {
    final isCustomerSign = widget.signatueType == 'hos';
    final isDriverSign = widget.signatueType == 'tes';
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (bool didPop, Object? result) {
        if (didPop || !context.mounted) return;
        Navigator.of(context).pop('OK');
      },
      child: TesScreenScaffold(
        title: 'ลงลายเซ็นต์ ${SignaturePreviewList.typeDisplayName(widget.signatueType)}',
        onRefresh: () async => setState(() {}),
        body: ListView(
          physics: tesRefreshScrollPhysics,
          padding: const EdgeInsets.only(bottom: 24),
          children: <Widget>[
            if (_isSaving)
              const InlineLoadingBanner(message: 'กำลังบันทึกลายเซ็น…'),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    isCustomerSign
                        ? Icons.local_hospital_outlined
                        : isDriverSign
                            ? Icons.local_shipping_outlined
                            : Icons.business_outlined,
                    size: 28,
                    color: AppTheme.primary600,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          widget.parameters.hospitalname,
                          style: AppTheme.prompt(
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.primary700,
                            height: 1.25,
                          ),
                        ),
                        if (isCustomerSign || isDriverSign) ...[
                          const SizedBox(height: 2),
                          Text(
                            isCustomerSign
                                ? 'ลูกค้า/เจ้าหน้าที่'
                                : 'พนักงานขับรถ',
                            style: AppTheme.prompt(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.gray600,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Signature(
              controller: _controller,
              height: MediaQuery.of(context).size.height / 2.5,
              backgroundColor: AppTheme.gray200,
            ),
            Container(
              color: AppTheme.gray200,
              padding: const EdgeInsets.fromLTRB(15, 0, 15, 15),
              child: TextField(
                controller: fieldSignName,
                decoration: InputDecoration(
                  isDense: true,
                  labelText: 'กรอกชื่อตัวบรรจง..ที่นี่...',
                  labelStyle: AppTheme.prompt(
                    fontSize: 14,
                    color: AppTheme.gray600,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 15),
            Container(
              decoration: const BoxDecoration(color: AppTheme.gray800),
              padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 12),
              child: Row(
                children: <Widget>[
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () {
                        if (_controller.isNotEmpty) {
                          _controller.toPngBytes().then((value) {
                            if (value != null) {
                              confirmSaveSignature(value);
                            }
                          });
                        }
                      },
                      icon: const Icon(Icons.check_circle_outline, size: 22),
                      label: Text(
                        'ตกลง',
                        style: AppTheme.prompt(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      style: TextButton.styleFrom(
                        foregroundColor: AppTheme.primary400,
                        padding: const EdgeInsets.symmetric(vertical: 12),
                      ),
                    ),
                  ),
                  Expanded(
                    child: TextButton.icon(
                      onPressed: () {
                        setState(() => _controller.clear());
                      },
                      icon: const Icon(Icons.refresh_rounded, size: 22),
                      label: Text(
                        'เคลียร์',
                        style: AppTheme.prompt(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      style: TextButton.styleFrom(
                        foregroundColor: Colors.white70,
                        padding: const EdgeInsets.symmetric(vertical: 12),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            // เซ็นทีละบทบาท — ไม่โชว์พรีวิวลายเซ็นซ้ำด้านล่าง
          ],
        ),
        floatingActionButton: SignaturePrintSpeedDial(
          transectionId: widget.parameters.id,
          signCount: _sign,
        ),
      ),
    );
  }

  void confirmSaveSignature(Uint8List dataImage) {
    if (fieldSignName.text.trim() == '') {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'โปรดกรอกชื่อตัวบรรจงก่อน!!!',
        10,
        true,
      );
      return;
    }
    if (widget.signatueType == 'tes' && dataImageTES.isNotEmpty) {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'ไม่สามารถแก้ไขลายเซ็นต์พนักงานขับรถได้แล้ว!!!',
        10,
        true,
      );
      return;
    }
    if (widget.signatueType == 'hos' && dataImageHOS.isNotEmpty) {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'ไม่สามารถแก้ไขลายเซ็นต์เจ้าหน้าที่โรงพยาบาลได้แล้ว!!!',
        10,
        true,
      );
      return;
    }
    if (widget.signatueType == 'fac' && dataImageFAC.isNotEmpty) {
      Services().flushBarAlert(
        context,
        'ผิดพลาด!!!',
        'ไม่สามารถแก้ไขลายเซ็นต์เจ้าหน้าที่โรงกำจัดมูลฝอยได้แล้ว!!!',
        10,
        true,
      );
      return;
    }

    ScanQrBin()
        .showDialogConfirmEnterDATA(context, 'ยืนยันบันทึก', 'ยืนยันบันทึกข้อมูล กดปุ่ม ตกลง')
        .then((value) {
      if (value == true) {
        saveSignature(dataImage).then((res) async {
          if (!mounted) return;
          if (res == true) {
            if (!mounted) return;
            appDebugLog(widget.signatueType);
            Navigator.of(context).pop(widget);
          }
        }).catchError((onError) {
          appDebugLog('Error!!! saveSignature():  $onError');
        });
      }
    });
  }

  Future<bool> saveSignature(Uint8List dataImage) async {
    if (!mounted) return false;
    setState(() => _isSaving = true);
    try {
      return await SignatureSaveService().save(
        context: context,
        mounted: mounted,
        setState: setState,
        dataImage: dataImage,
        parameters: widget.parameters,
        signatueType: widget.signatueType,
        resultTransectionEMP: widget.resultTransectionEMP,
        fieldSignName: fieldSignName,
        dataImageTES: dataImageTES,
        dataImageHOS: dataImageHOS,
        dataImageFAC: dataImageFAC,
        onSignCount: (count) {
          setState(() => _sign = count);
        },
        onImages: (tes, hos, fac) {
          setState(() {
            dataImageTES = tes;
            dataImageHOS = hos;
            dataImageFAC = fac;
          });
        },
        onClearCanvas: () => _controller.clear(),
      );
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  Future<void> loadSignatureImages() async {
    if (!mounted) return;

    dataImageTES = Uint8List(0);
    dataImageHOS = Uint8List(0);
    dataImageFAC = Uint8List(0);
    fieldSignName.text = '';
    if (widget.signatueType == 'tes') {
      fieldSignName.text = widget.resultTransectionEMP.drivername;
    }
    _sign = 0;

    var base64TES = '';
    var base64HOS = '';
    var base64FAC = '';
    totalWasteWeight = widget.resultTransectionEMP.sumwg;

    try {
      final sv = Services();
      sv.apiUrl = 'api/transectiondtl/signature/get';
      final res = await sv.postData(
        {'transection_id': widget.parameters.id},
        context,
        null,
      );
      if (!mounted) return;
      if (res['statusCode'].toString() == '200') {
        final body = json.decode(res['body']);
        if (body['fnsuccess'].toString() == 'true') {
          base64TES = body['base64_tes']?.toString().replaceAll('null', '') ?? '';
          base64HOS = body['base64_hos']?.toString().replaceAll('null', '') ?? '';
          base64FAC = body['base64_fac']?.toString().replaceAll('null', '') ?? '';
          totalWasteWeight =
              double.tryParse(body['total_waste_weight']?.toString() ?? '') ??
                  totalWasteWeight;
        }
      }
    } catch (_) {
      // Fall back to envelope markers when preview API is unavailable.
      base64TES = widget.resultTransectionEMP.tessign;
      base64HOS = widget.resultTransectionEMP.hossign;
      base64FAC = widget.resultTransectionEMP.facsign;
    }

    _applySignaturePreview(base64TES, base64HOS, base64FAC);
  }

  void _applySignaturePreview(String base64TES, String base64HOS, String base64FAC) {
    if (!mounted) return;

    var signCount = 0;
    Uint8List tes = Uint8List(0);
    Uint8List hos = Uint8List(0);
    Uint8List fac = Uint8List(0);

    final tesBytes = SignatureImageUtils.tryDecode(base64TES);
    if (tesBytes != null) {
      tes = tesBytes;
      signCount++;
    } else if (SignatureImageUtils.isRecorded(base64TES)) {
      signCount++;
    }

    final hosBytes = SignatureImageUtils.tryDecode(base64HOS);
    if (hosBytes != null) {
      hos = hosBytes;
      signCount++;
    } else if (SignatureImageUtils.isRecorded(base64HOS)) {
      signCount++;
    }

    final facBytes = SignatureImageUtils.tryDecode(base64FAC);
    if (facBytes != null) {
      fac = facBytes;
      signCount++;
    } else if (SignatureImageUtils.isRecorded(base64FAC)) {
      signCount++;
    }

    setState(() {
      _sign = signCount;
      dataImageTES = tes;
      dataImageHOS = hos;
      dataImageFAC = fac;
    });
  }
}
