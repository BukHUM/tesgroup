import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// Text input of the UI kit: visible label above, required mark, hint and Thai error under the
/// field, ring-only focus, start-aligned with a max width (`.ai/rules/50-ui-ux.md`).
class AppTextField extends StatelessWidget {
  const AppTextField({
    super.key,
    required this.label,
    this.controller,
    this.hint,
    this.errorText,
    this.placeholder,
    this.isRequired = false,
    this.enabled = true,
    this.obscureText = false,
    this.keyboardType,
    this.textInputAction,
    this.autofillHints,
    this.inputFormatters,
    this.onChanged,
    this.onSubmitted,
    this.maxWidth = AppLayout.fieldMaxWidth,
  });

  final String label;
  final TextEditingController? controller;
  final String? hint;
  final String? errorText;
  final String? placeholder;
  final bool isRequired;
  final bool enabled;
  final bool obscureText;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final Iterable<String>? autofillHints;
  final List<TextInputFormatter>? inputFormatters;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onSubmitted;
  final double maxWidth;

  @override
  Widget build(BuildContext context) {
    final labelStyle = Theme.of(context).textTheme.labelLarge;
    return ConstrainedBox(
      constraints: BoxConstraints(maxWidth: maxWidth),
      child: MergeSemantics(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text.rich(
              TextSpan(
                text: label,
                children: [
                  if (isRequired)
                    const TextSpan(text: ' *', style: TextStyle(color: AppColors.danger600)),
                ],
              ),
              style: labelStyle,
            ),
            const SizedBox(height: AppSpace.s1),
            RingFocus(
              child: TextField(
                controller: controller,
                enabled: enabled,
                obscureText: obscureText,
                keyboardType: keyboardType,
                textInputAction: textInputAction,
                autofillHints: autofillHints,
                inputFormatters: inputFormatters,
                onChanged: onChanged,
                onSubmitted: onSubmitted,
                // Borders come from the theme (focusedBorder == enabledBorder). Do not override here.
                decoration: InputDecoration(hintText: placeholder, helperText: hint, errorText: errorText),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
