import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

enum AppButtonVariant { primary, secondary, quiet, danger }

/// Button of the UI kit: keyboard-only ring focus, busy state that blocks double submits.
class AppButton extends StatelessWidget {
  const AppButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.variant = AppButtonVariant.primary,
    this.icon,
    this.busy = false,
  });

  final String label;
  final VoidCallback? onPressed;
  final AppButtonVariant variant;
  final IconData? icon;

  /// While true the button is disabled and shows progress (e.g. during submit).
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final action = busy ? null : onPressed;
    final content = Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (busy)
          const SizedBox.square(dimension: AppIcons.sizeSmall, child: CircularProgressIndicator(strokeWidth: 2))
        else if (icon != null)
          Icon(icon, size: AppIcons.sizeSmall),
        if (busy || icon != null) const SizedBox(width: AppSpace.s2),
        Text(label),
      ],
    );
    final button = switch (variant) {
      AppButtonVariant.primary => FilledButton(onPressed: action, child: content),
      AppButtonVariant.danger => FilledButton(
        onPressed: action,
        style: FilledButton.styleFrom(backgroundColor: AppColors.danger600, foregroundColor: AppColors.white),
        child: content,
      ),
      AppButtonVariant.secondary => OutlinedButton(onPressed: action, child: content),
      AppButtonVariant.quiet => TextButton(onPressed: action, child: content),
    };
    return RingFocus(keyboardOnly: true, child: button);
  }
}
