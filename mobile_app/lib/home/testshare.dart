import 'package:flutter/material.dart';
import 'package:flutter/services.dart' show rootBundle;
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:share_plus/share_plus.dart';

/// Dev-only screen: share a bundled sample image (no external legacy URLs).
class TestShare extends StatefulWidget {
  const TestShare({super.key});

  @override
  State<TestShare> createState() => _TestShareState();
}

class _TestShareState extends State<TestShare> {
  static const String _assetPath = 'images/doc011.jpg';

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'ทดสอบแชร์',
      onRefresh: () async => setState(() {}),
      body: const TesScrollableForRefresh(
        child: Center(
          child: Image(
            image: AssetImage(_assetPath),
            fit: BoxFit.contain,
          ),
        ),
      ),
      floatingActionButton: FloatingActionButton(
        tooltip: 'แชร์ไฟล์',
        onPressed: btnOnPress,
        child: const Icon(Icons.share),
      ),
    );
  }

  Future<void> btnOnPress() async {
    final data = await rootBundle.load(_assetPath);
    final bytes = data.buffer.asUint8List();
    final xf = XFile.fromData(
      bytes,
      name: 'doc011.jpg',
      mimeType: 'image/jpeg',
    );
    await SharePlus.instance.share(
      ShareParams(files: [xf], text: 'doc 01/1'),
    );
  }
}
