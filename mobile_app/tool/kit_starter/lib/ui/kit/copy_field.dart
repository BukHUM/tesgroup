import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// A value the admin copies back into a provider console (callback/webhook URL).
/// Never use for secrets (`.ai/rules/30-security.md` M6).
class CopyField extends StatelessWidget {
  const CopyField({super.key, required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final theme = Theme.of(context);
    return ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: AppLayout.fieldMaxWidthWide),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: theme.textTheme.labelLarge),
          const SizedBox(height: AppSpace.s1),
          DecoratedBox(
            decoration: BoxDecoration(
              color: AppColors.ink50,
              border: Border.all(color: AppColors.ink300),
              borderRadius: BorderRadius.circular(AppRadius.md),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: AppSpace.s3),
                    child: SelectableText(value, maxLines: 1),
                  ),
                ),
                RingFocus(
                  keyboardOnly: true,
                  child: IconButton(
                    tooltip: l10n.actionCopy,
                    icon: const Icon(AppIcons.copy, size: AppIcons.sizeSmall),
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: value));
                      if (!context.mounted) return;
                      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.copied)));
                    },
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
