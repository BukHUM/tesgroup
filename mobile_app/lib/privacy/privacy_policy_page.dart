import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_widget_from_html/flutter_widget_from_html.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell_scaffold.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:http/http.dart' as http;

/// Opens the WTMS privacy policy (`/mobile/privacy`) inside the app.
void showPrivacyPolicyPage(BuildContext context) {
  Navigator.of(context).push<void>(
    MaterialPageRoute<void>(
      builder: (_) => const PrivacyPolicyPage(),
    ),
  );
}

Future<String> fetchPrivacyPolicyHtml({http.Client? client}) async {
  final owned = client == null;
  final c = client ?? http.Client();
  try {
    final uri = Uri.parse(ApiConfig.privacyPolicyUrl());
    final res = await c.get(uri);
    if (res.statusCode != 200) {
      throw PrivacyPolicyLoadException(
        'โหลดหน้านโยบายไม่สำเร็จ (${res.statusCode})',
      );
    }
    return utf8.decode(res.bodyBytes);
  } finally {
    if (owned) {
      c.close();
    }
  }
}

class PrivacyPolicyLoadException implements Exception {
  PrivacyPolicyLoadException(this.message);

  final String message;

  @override
  String toString() => message;
}

class PrivacyPolicyPage extends StatefulWidget {
  const PrivacyPolicyPage({super.key});

  @override
  State<PrivacyPolicyPage> createState() => _PrivacyPolicyPageState();
}

class _PrivacyPolicyPageState extends State<PrivacyPolicyPage> {
  String? _html;
  String? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final html = await fetchPrivacyPolicyHtml();
      if (!mounted) return;
      setState(() {
        _html = html;
        _loading = false;
      });
    } on PrivacyPolicyLoadException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบอินเทอร์เน็ตแล้วลองใหม่';
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'นโยบายความเป็นส่วนตัว',
      onRefresh: _load,
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading && _html == null) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primary600),
      );
    }

    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                _error!,
                textAlign: TextAlign.center,
                style: GoogleFonts.prompt(
                  fontSize: 14,
                  color: AppTheme.gray700,
                ),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: _load,
                child: Text(
                  'ลองใหม่',
                  style: GoogleFonts.prompt(fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
        ),
      );
    }

    return TesScrollableForRefresh(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 24),
      child: HtmlWidget(
        _html ?? '',
        textStyle: GoogleFonts.prompt(
          fontSize: 15,
          height: 1.65,
          color: AppTheme.gray800,
        ),
      ),
    );
  }
}
