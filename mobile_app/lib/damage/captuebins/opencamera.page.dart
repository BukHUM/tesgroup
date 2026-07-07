import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:image_cropper/image_cropper.dart';
import 'package:image_picker/image_picker.dart';

class OpenCameraPage extends StatefulWidget {
  const OpenCameraPage({super.key});

  @override
  State<OpenCameraPage> createState() => _OpenCameraPageState();
}

class _OpenCameraPageState extends State<OpenCameraPage> {
  File? _selectedFile;
  bool _inProcess = false;

  final ImagePicker _picker = ImagePicker();
  final ImageCropper _cropper = ImageCropper();

  Widget getImageWidget() {
    final File? f = _selectedFile;
    if (f == null) {
      return SizedBox(
        width: 250,
        height: 250,
        child: DecoratedBox(
          decoration: BoxDecoration(
            color: AppTheme.gray200,
            borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          ),
          child: Icon(Icons.image_outlined, size: 64, color: AppTheme.gray600),
        ),
      );
    }
    return Image.file(
      f,
      width: 250,
      height: 250,
      fit: BoxFit.cover,
    );
  }

  Future<void> getImage(ImageSource source) async {
    setState(() {
      _inProcess = true;
    });
    final XFile? picked = await _picker.pickImage(source: source);
    if (picked == null) {
      setState(() {
        _inProcess = false;
      });
      return;
    }

    final CroppedFile? cropped = await _cropper.cropImage(
      sourcePath: picked.path,
      aspectRatio: const CropAspectRatio(ratioX: 1, ratioY: 1),
      compressQuality: 100,
      maxWidth: 700,
      maxHeight: 700,
      compressFormat: ImageCompressFormat.jpg,
      uiSettings: [
        AndroidUiSettings(
          toolbarColor: AppTheme.primary600,
          toolbarTitle: 'ครอปรูป',
          statusBarLight: false,
          backgroundColor: Colors.white,
        ),
      ],
    );

    setState(() {
      _selectedFile = cropped != null ? File(cropped.path) : null;
      _inProcess = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ถ่าย / เลือกรูป',
      onRefresh: () async => setState(() {}),
      body: Stack(
        children: <Widget>[
          ListView(
            physics: tesRefreshScrollPhysics,
            padding: const EdgeInsets.all(AppTheme.screenPaddingH),
            children: <Widget>[
              Center(child: ClipRRect(
                borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                child: getImageWidget(),
              )),
              const SizedBox(height: AppTheme.gapXl),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: <Widget>[
                  FilledButton.icon(
                    onPressed: () => getImage(ImageSource.camera),
                    icon: const Icon(Icons.photo_camera_outlined),
                    label: const Text('กล้อง'),
                  ),
                  OutlinedButton.icon(
                    onPressed: () => getImage(ImageSource.gallery),
                    icon: const Icon(Icons.photo_library_outlined),
                    label: const Text('แกลเลอรี'),
                  ),
                ],
              ),
            ],
          ),
          if (_inProcess)
            ColoredBox(
              color: Colors.white.withValues(alpha: 0.85),
              child: const Center(
                child: CircularProgressIndicator(),
              ),
            ),
        ],
      ),
    );
  }
}
