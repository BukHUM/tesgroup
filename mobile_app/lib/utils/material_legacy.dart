import 'package:flutter/material.dart';

/// Compatibility widgets removed from Material (use [ElevatedButton] / [OutlinedButton] in new code).
class RaisedButton extends StatelessWidget {
  const RaisedButton({
    super.key,
    required this.onPressed,
    this.child,
    this.color,
    this.textColor,
    this.padding,
    this.disabledColor,
    this.shape,
  });

  final VoidCallback? onPressed;
  final Widget? child;
  final Color? color;
  final Color? textColor;
  final EdgeInsetsGeometry? padding;
  final Color? disabledColor;
  final OutlinedBorder? shape;

  @override
  Widget build(BuildContext context) {
    return ElevatedButton(
      style: ElevatedButton.styleFrom(
        backgroundColor: color ?? Colors.transparent,
        foregroundColor: textColor,
        disabledBackgroundColor: disabledColor,
        padding: padding,
        elevation: 0,
        shadowColor: Colors.transparent,
        surfaceTintColor: Colors.transparent,
        shape: shape is RoundedRectangleBorder ? shape as RoundedRectangleBorder? : null,
      ),
      onPressed: onPressed,
      child: child,
    );
  }
}

class OutlineButton extends StatelessWidget {
  const OutlineButton({
    super.key,
    this.onPressed,
    this.child,
    this.padding,
  });

  final VoidCallback? onPressed;
  final Widget? child;
  final EdgeInsetsGeometry? padding;

  @override
  Widget build(BuildContext context) {
    return OutlinedButton(
      style: OutlinedButton.styleFrom(padding: padding),
      onPressed: onPressed,
      child: child,
    );
  }
}
