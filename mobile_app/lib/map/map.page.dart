import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

/// หน้าแผนที่เดิม (Google Maps) ถูกคอมเมนต์ออก — ใช้ placeholder จนกว่าจะเปิด
/// `google_maps_flutter` + API key / policy อีกครั้ง
class MapPage extends StatelessWidget {
  const MapPage({super.key});

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'แผนที่',
      onRefresh: () async {},
      body: TesScrollableForRefresh(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Text(
              'หน้าแผนที่ยังไม่เปิดใช้งาน — รอตั้งค่าแพ็กเกจแผนที่และ API',
              textAlign: TextAlign.center,
              style: AppTheme.prompt(fontSize: 15, color: AppTheme.gray600),
            ),
          ),
        ),
      ),
    );
  }
}
