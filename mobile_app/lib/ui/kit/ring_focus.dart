import 'package:flutter/widgets.dart';

import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// The ONE focus indicator of the app: a ring drawn outside the child (AGENTS.md rule 11).
/// The child's border never changes on focus.
///
/// `keyboardOnly: true` (buttons, links, menu triggers) shows the ring only when focus came
/// from the keyboard (`FocusHighlightMode.traditional`) — the `:focus-visible` equivalent.
class RingFocus extends StatefulWidget {
  const RingFocus({
    super.key,
    required this.child,
    this.keyboardOnly = false,
    this.borderRadius = AppRadius.md,
  });

  final Widget child;
  final bool keyboardOnly;
  final double borderRadius;

  @override
  State<RingFocus> createState() => _RingFocusState();
}

class _RingFocusState extends State<RingFocus> {
  bool _hasFocus = false;
  bool _keyboardMode = FocusManager.instance.highlightMode == FocusHighlightMode.traditional;

  @override
  void initState() {
    super.initState();
    FocusManager.instance.addHighlightModeListener(_onHighlightMode);
  }

  @override
  void dispose() {
    FocusManager.instance.removeHighlightModeListener(_onHighlightMode);
    super.dispose();
  }

  void _onHighlightMode(FocusHighlightMode mode) {
    final keyboard = mode == FocusHighlightMode.traditional;
    if (keyboard != _keyboardMode) setState(() => _keyboardMode = keyboard);
  }

  @override
  Widget build(BuildContext context) {
    final showRing = _hasFocus && (!widget.keyboardOnly || _keyboardMode);
    return Focus(
      canRequestFocus: false,
      skipTraversal: true,
      onFocusChange: (focused) => setState(() => _hasFocus = focused),
      child: DecoratedBox(
        key: const ValueKey('ring-focus-decoration'),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(widget.borderRadius),
          boxShadow: showRing ? const [BoxShadow(color: AppRing.color, spreadRadius: AppRing.width)] : const [],
        ),
        child: widget.child,
      ),
    );
  }
}
