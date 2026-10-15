import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import 'package:{{PACKAGE_NAME}}/core/links/external_links.dart';
import 'package:{{PACKAGE_NAME}}/core/logging/app_log.dart';
import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/copy_field.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

@immutable
class HintCopyValue {
  const HintCopyValue({required this.label, required this.value});
  final String label;
  final String value;
}

/// Panel hint (`.ai/rules/50-ui-ux.md` → Hints): 1 why · 2 official link(s) · 3 steps ·
/// 4 values to copy back. Plain Thai for non-technical admins.
class AppHint extends StatelessWidget {
  const AppHint({
    super.key,
    required this.why,
    this.links = const [],
    this.steps = const [],
    this.copyValues = const [],
  });

  final String why;
  final List<ExternalLink> links;

  /// 2–5 short steps naming fields exactly as the provider shows them.
  final List<String> steps;
  final List<HintCopyValue> copyValues;

  @override
  Widget build(BuildContext context) {
    final text = Theme.of(context).textTheme.bodyMedium;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: AppColors.ink50,
        border: Border.all(color: AppColors.ink200),
        borderRadius: BorderRadius.circular(AppRadius.md),
      ),
      child: Padding(
        padding: const EdgeInsets.all(AppSpace.s4),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: AppLayout.proseMaxWidth),
              child: Text(why, style: text),
            ),
            if (links.isNotEmpty) ...[
              const SizedBox(height: AppSpace.s3),
              Wrap(
                spacing: AppSpace.s4,
                runSpacing: AppSpace.s2,
                children: [for (final link in links) _ExternalLinkButton(link: link)],
              ),
            ],
            if (steps.isNotEmpty) ...[
              const SizedBox(height: AppSpace.s3),
              for (final (index, step) in steps.indexed)
                Padding(
                  padding: const EdgeInsets.only(bottom: AppSpace.s1),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SizedBox(width: AppSpace.s6, child: Text('${index + 1}.', style: text)),
                      Expanded(child: Text(step, style: text)),
                    ],
                  ),
                ),
            ],
            for (final copy in copyValues) ...[
              const SizedBox(height: AppSpace.s3),
              CopyField(label: copy.label, value: copy.value),
            ],
          ],
        ),
      ),
    );
  }
}

class _ExternalLinkButton extends StatelessWidget {
  const _ExternalLinkButton({required this.link});

  final ExternalLink link;

  @override
  Widget build(BuildContext context) {
    return RingFocus(
      keyboardOnly: true,
      borderRadius: AppRadius.sm,
      child: Semantics(
        link: true,
        child: InkWell(
          onTap: _open,
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: AppSpace.s2),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(link.label, style: const TextStyle(color: AppColors.brand700, fontWeight: FontWeight.w500)),
                const SizedBox(width: AppSpace.s1),
                Text('(${link.host})', style: const TextStyle(color: AppColors.ink600, fontSize: AppFont.sizeSm)),
                const SizedBox(width: AppSpace.s1),
                const Icon(AppIcons.externalLink, size: AppIcons.sizeSmall, color: AppColors.ink600),
              ],
            ),
          ),
        ),
      ),
    );
  }

  /// Opens in the external browser (the app never handles provider logins in-app).
  Future<void> _open() async {
    final opened = await launchUrl(link.uri, mode: LaunchMode.externalApplication);
    if (!opened) AppLog.warning('Could not open ${link.host}', name: 'links');
  }
}
