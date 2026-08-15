import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/collection/collection_photo_capture.dart';
import 'package:flutterapp/collection/sign_confirm_flow.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class CollectionPhotosPage extends StatefulWidget {
  const CollectionPhotosPage({
    super.key,
    required this.parameters,
    required this.transactionId,
  });

  final HospitalsModel parameters;
  final int transactionId;

  @override
  State<CollectionPhotosPage> createState() => _CollectionPhotosPageState();
}

class _CollectionPhotosPageState extends State<CollectionPhotosPage> {
  final CollectionFlowApi _api = CollectionFlowApi();
  final SignConfirmFlow _signFlow = SignConfirmFlow();
  bool _loading = true;
  bool _uploading = false;
  int _photoCount = 0;
  int _photosMax = 5;
  bool _photosComplete = false;
  String _customerSignMode = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final envelope = await _api.listPhotos(widget.transactionId);
      final data = envelope.data;
      if (data is Map) {
        final status = data['status'];
        if (status is Map) {
          _photoCount = int.tryParse('${status['photo_count']}') ?? 0;
          _photosMax = int.tryParse('${status['photos_max']}') ?? 5;
          if (_photosMax < 1) _photosMax = 5;
          _photosComplete = status['photos_complete'] == true;
          _customerSignMode = status['customer_sign_mode']?.toString() ?? '';
        }
        final photos = data['photos'];
        if (photos is List) {
          _photoCount = photos.length;
        }
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  bool get _atMax => _photoCount >= _photosMax;

  Future<void> _capture() async {
    if (_atMax) {
      await Services().alertOK(
        context,
        'ครบจำนวนแล้ว',
        'ถ่ายรูปได้สูงสุด $_photosMax รูป',
      );
      return;
    }
    setState(() => _uploading = true);
    try {
      final ok = await CollectionPhotoCapture.captureAndUpload(
        context,
        transactionId: widget.transactionId,
        api: _api,
        onUploadPhaseStarted: () {
          if (mounted) setState(() => _uploading = true);
        },
        onUploadPhaseEnded: () {
          if (mounted) setState(() => _uploading = false);
        },
      );
      if (!mounted || !ok) return;
      await _load();
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  Future<void> _goConfirm() async {
    if (!_photosComplete && _photoCount < 1) {
      await Services().alertOK(context, 'ถ่ายรูปก่อน', 'ต้องถ่ายรูปหลักฐานอย่างน้อย 1 รูป');
      return;
    }
    if (!mounted) return;
    final ok = await _signFlow.openCustomerConfirm(
      context,
      parameters: widget.parameters,
      transactionId: widget.transactionId,
      customerSignMode: _customerSignMode,
    );
    if (mounted && ok) {
      Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ถ่ายรูปหลักฐาน',
      onRefresh: _load,
      body: ListView(
        physics: tesRefreshScrollPhysics,
        padding: const EdgeInsets.all(16),
        children: [
          Text(widget.parameters.hospitalname, style: AppTheme.prompt(fontSize: 16, color: AppTheme.primary600)),
          const SizedBox(height: 12),
          if (_loading || _uploading) ...[
            const LinearProgressIndicator(),
            if (_uploading)
              Padding(
                padding: const EdgeInsets.only(top: 8, bottom: 4),
                child: Row(
                  children: [
                    const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2.5),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'กำลังอัปโหลดรูป… กรุณารอสักครู่',
                        style: AppTheme.prompt(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.primary700,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
          ],
          if (TransactionCollectionMode.isBagOnly(widget.parameters.tankcar))
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                'ถ่ายรูปถุงขยะแดง — อย่างน้อย 1 รูป',
                style: AppTheme.prompt(fontSize: 14, color: AppTheme.gray700, height: 1.4),
              ),
            ),
          Text(
            'รูปที่อัปโหลด: $_photoCount / $_photosMax (อย่างน้อย 1 รูป)',
            style: AppTheme.prompt(fontSize: 14),
          ),
          if (_photosComplete)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                _atMax
                    ? 'ถ่ายครบจำนวนสูงสุดแล้ว'
                    : 'ครบขั้นต่ำแล้ว — กดถ่ายรูปเพิ่มได้อีกจนกว่าจะครบ $_photosMax รูป',
                style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600, height: 1.4),
              ),
            ),
          const SizedBox(height: 24),
          TesGradientActionButton(
            label: _uploading
                ? 'กำลังอัปโหลด…'
                : (_atMax ? 'ถ่ายครบแล้ว' : 'ถ่ายรูป'),
            onPressed: _capture,
            enabled: !_uploading && !_atMax,
            gradientColors: AppGradients.hospital,
          ),
          const SizedBox(height: 12),
          TesGradientActionButton(
            label: MobileSignModePolicy.customerActionLabel(
              complete: false,
              customerSignMode: _customerSignMode,
            ),
            onPressed: _goConfirm,
            enabled: (_photosComplete || _photoCount > 0) && !_uploading,
            gradientColors: AppGradients.arrived,
          ),
        ],
      ),
    );
  }
}
