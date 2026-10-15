import 'package:flutter/widgets.dart';

import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// The ONE horizontal gutter shared by the top bar and every screen body (AGENTS.md rule 17).
abstract final class AppGutter {
  /// 16 / 24 / 32 at < 640 / < 1024 / ≥ 1024 px window width.
  static double of(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width;
    if (width >= AppBreakpoints.lg) return AppGutterSize.lg;
    if (width >= AppBreakpoints.sm) return AppGutterSize.sm;
    return AppGutterSize.base;
  }

  static EdgeInsetsDirectional horizontal(BuildContext context) =>
      EdgeInsetsDirectional.symmetric(horizontal: of(context));
}

/// Screen body wrapper: full width beside the navigation, same gutter as the top bar.
/// Never wrap screens in `Center` + `ConstrainedBox(maxWidth)` — limit widths on elements instead.
class AppPage extends StatelessWidget {
  const AppPage({super.key, required this.child, this.top = AppSpace.s6, this.bottom = AppSpace.s6});

  final Widget child;
  final double top;
  final double bottom;

  @override
  Widget build(BuildContext context) {
    final gutter = AppGutter.of(context);
    return Padding(
      padding: EdgeInsetsDirectional.fromSTEB(gutter, top, gutter, bottom),
      child: child,
    );
  }
}
