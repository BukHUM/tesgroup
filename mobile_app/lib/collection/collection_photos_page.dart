import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/collection/collection_flow_api.dart';
import 'package:flutterapp/collection/customer_confirm_page.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:image_picker/image_picker.dart';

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
  final ImagePicker _picker = ImagePicker();
  bool _loading = true;
  bool _uploading = false;
  int _photoCount = 0;
  bool _photosComplete = false;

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
          _photosComplete = status['photos_complete'] == true;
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

  Future<void> _capture() async {
    final file = await _picker.pickImage(source: ImageSource.camera, imageQuality: 75);
    if (file == null || !mounted) return;
    setState(() => _uploading = true);
    try {
      final bytes = await file.readAsBytes();
      final b64 = base64Encode(bytes);
      final envelope = await _api.savePhoto(widget.transactionId, base64: b64);
      if (!mounted) return;
      if (!envelope.success) {
        await Services().alertOK(context, 'ผิดพลาด', envelope.userMessage);
        return;
      }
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
    final ok = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => CustomerConfirmPage(
          parameters: widget.parameters,
          transactionId: widget.transactionId,
        ),
      ),
    );
    if (mounted && ok == true) {
      Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ถ่ายรูปหลักฐาน',
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(widget.parameters.hospitalname, style: AppTheme.prompt(fontSize: 16, color: AppTheme.primary600)),
          const SizedBox(height: 12),
          if (_loading || _uploading)
            const LinearProgressIndicator(),
          Text('รูปที่อัปโหลด: $_photoCount', style: AppTheme.prompt(fontSize: 14)),
          const SizedBox(height: 24),
          TesGradientActionButton(
            label: 'ถ่ายรูป',
            onPressed: _capture,
            enabled: !_uploading,
            gradientColors: AppGradients.homeMenuHospital,
          ),
          const SizedBox(height: 12),
          TesGradientActionButton(
            label: 'ให้ลูกค้ายืนยัน PIN',
            onPressed: _goConfirm,
            enabled: (_photosComplete || _photoCount > 0) && !_uploading,
            gradientColors: AppGradients.arrived,
          ),
        ],
      ),
    );
  }
}
