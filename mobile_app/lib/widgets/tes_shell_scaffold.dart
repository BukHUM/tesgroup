import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// Inner flows: [AppTheme.gray50] scaffold + themed app bar + optional FAB.
class TesScreenScaffold extends StatelessWidget {
  const TesScreenScaffold({
    super.key,
    required this.title,
    required this.body,
    this.leading,
    this.actions,
    this.bottom,
    this.floatingActionButton,
    this.resizeToAvoidBottomInset,
    this.bottomNavigationBar,
  });

  final String title;
  final Widget body;
  final Widget? leading;
  final List<Widget>? actions;
  final PreferredSizeWidget? bottom;
  final Widget? floatingActionButton;
  final bool? resizeToAvoidBottomInset;
  final Widget? bottomNavigationBar;

  @override
  Widget build(BuildContext context) {
    final canPop = Navigator.of(context).canPop();
    return Scaffold(
      backgroundColor: AppTheme.gray50,
      resizeToAvoidBottomInset: resizeToAvoidBottomInset,
      appBar: AppBar(
        leading: leading ??
            (canPop
                ? IconButton(
                    icon: const Icon(Icons.arrow_back_rounded),
                    onPressed: () => Navigator.of(context).maybePop(),
                  )
                : null),
        title: Text(
          title,
          style: GoogleFonts.prompt(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            color: AppTheme.gray800,
          ),
        ),
        actions: actions,
        bottom: bottom,
      ),
      // กันปุ่มนำทาง Android (3 ปุ่ม / gesture) ทับเนื้อหา — ลูกที่มี SafeArea ล่างเองไม่ซ้ำ (removeBottom)
      body: SafeArea(
        top: false,
        minimum: EdgeInsets.zero,
        child: MediaQuery.removePadding(
          context: context,
          removeBottom: true,
          child: body,
        ),
      ),
      floatingActionButton: floatingActionButton,
      bottomNavigationBar: bottomNavigationBar,
    );
  }
}

/// Sticky bottom actions (white bar + top border).
class TesBottomBar extends StatelessWidget {
  const TesBottomBar({
    super.key,
    required this.child,
  });

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Material(
      elevation: 6,
      color: Colors.white,
      child: SafeArea(
        top: false,
        child: Container(
          width: double.infinity,
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(
              top: BorderSide(color: AppTheme.gray200),
            ),
          ),
          padding: const EdgeInsets.symmetric(
            horizontal: AppTheme.gapMd,
            vertical: AppTheme.gapSm,
          ),
          child: child,
        ),
      ),
    );
  }
}
