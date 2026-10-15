import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/app_button.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/app_text_field.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Secret setting (API key, channel secret): never re-displayed. Shows `••••  ตั้งค่าแล้ว`
/// + "เปลี่ยนค่า"; an empty field means "keep the current value" (`.ai/rules/50-ui-ux.md`).
class SecretField extends StatefulWidget {
  const SecretField({
    super.key,
    required this.label,
    required this.isSet,
    required this.controller,
    this.hint,
    this.errorText,
  });

  final String label;

  /// From the server: whether a value is stored. The value itself is never sent to the app.
  final bool isSet;

  /// Empty on save = keep the old value.
  final TextEditingController controller;
  final String? hint;
  final String? errorText;

  @override
  State<SecretField> createState() => _SecretFieldState();
}

class _SecretFieldState extends State<SecretField> {
  late bool _editing = !widget.isSet || widget.errorText != null;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    if (_editing) {
      return AppTextField(
        label: widget.label,
        controller: widget.controller,
        obscureText: true,
        hint: widget.isSet ? l10n.secretKeepHint : widget.hint,
        errorText: widget.errorText,
        autofillHints: const [],
      );
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(widget.label, style: Theme.of(context).textTheme.labelLarge),
        const SizedBox(height: AppSpace.s1),
        Row(
          children: [
            Text('••••  ${l10n.secretIsSet}', style: const TextStyle(color: AppColors.ink600)),
            const SizedBox(width: AppSpace.s3),
            AppButton(
              label: l10n.secretChange,
              variant: AppButtonVariant.quiet,
              onPressed: () => setState(() => _editing = true),
            ),
          ],
        ),
      ],
    );
  }
}
