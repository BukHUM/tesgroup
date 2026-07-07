import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';

enum _FirstWeightStepState { done, current, upcoming }

class FirstWeightStepper extends StatelessWidget {
  const FirstWeightStepper({
    super.key,
    required this.isSetPosition,
    required this.routeDone,
    required this.hospitalDone,
    required this.saveDone,
  });

  final bool isSetPosition;
  final bool routeDone;
  final bool hospitalDone;
  final bool saveDone;

  static const double _indicatorSize = 28;

  @override
  Widget build(BuildContext context) {
    final steps = isSetPosition
        ? <_StepUi>[
            _StepUi(
              label: 'เลือก รพ.',
              icon: Icons.local_hospital_outlined,
              done: hospitalDone,
            ),
            _StepUi(
              label: 'สแกน QR',
              icon: Icons.qr_code_scanner_rounded,
              done: saveDone,
            ),
          ]
        : <_StepUi>[
            _StepUi(
              label: 'เลือกสายงาน',
              icon: Icons.alt_route_rounded,
              done: routeDone,
            ),
            _StepUi(
              label: 'เลือก รพ.',
              icon: Icons.local_hospital_outlined,
              done: hospitalDone,
            ),
            _StepUi(
              label: 'สแกน QR',
              icon: Icons.qr_code_scanner_rounded,
              done: saveDone,
            ),
          ];

    final firstIncomplete = steps.indexWhere((s) => !s.done);
    final currentIndex = firstIncomplete < 0 ? steps.length - 1 : firstIncomplete;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            firstIncomplete < 0
                ? 'ครบทุกขั้นตอนแล้ว'
                : 'ขั้นตอนที่ ${currentIndex + 1} จาก ${steps.length}',
            textAlign: TextAlign.center,
            style: AppTheme.prompt(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: AppTheme.primary700,
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: _indicatorSize,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                for (var i = 0; i < steps.length; i++) ...[
                  if (i > 0)
                    Expanded(
                      child: _FirstWeightStepConnector(
                        left: steps[i - 1],
                        right: steps[i],
                        leftIndex: i - 1,
                        firstIncomplete: firstIncomplete,
                      ),
                    ),
                  SizedBox(
                    width: _indicatorSize,
                    height: _indicatorSize,
                    child: Center(
                      child: _stepIndicator(
                        steps[i],
                        _stateFor(i, steps, firstIncomplete),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 4),
          Row(
            children: [
              for (var i = 0; i < steps.length; i++)
                Expanded(
                  child: _stepLabel(
                    step: steps[i],
                    state: _stateFor(i, steps, firstIncomplete),
                    emphasize: i == currentIndex && !steps[i].done,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  _FirstWeightStepState _stateFor(
    int index,
    List<_StepUi> steps,
    int firstIncomplete,
  ) {
    if (steps[index].done) {
      return _FirstWeightStepState.done;
    }
    if (index == firstIncomplete) {
      return _FirstWeightStepState.current;
    }
    return _FirstWeightStepState.upcoming;
  }

  Widget _stepLabel({
    required _StepUi step,
    required _FirstWeightStepState state,
    required bool emphasize,
  }) {
    final labelColor = switch (state) {
      _FirstWeightStepState.done => AppTheme.successDark,
      _FirstWeightStepState.current => AppTheme.primary600,
      _FirstWeightStepState.upcoming => AppTheme.gray500,
    };

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          step.label,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(
            fontSize: 11,
            color: labelColor,
            fontWeight: emphasize ? FontWeight.w700 : FontWeight.w400,
            height: 1.2,
          ),
        ),
      ],
    );
  }

  Widget _stepIndicator(_StepUi step, _FirstWeightStepState state) {
    if (state == _FirstWeightStepState.done) {
      return Container(
        width: _indicatorSize,
        height: _indicatorSize,
        decoration: const BoxDecoration(
          color: AppTheme.success,
          shape: BoxShape.circle,
        ),
        child: const Icon(Icons.check, size: 16, color: Colors.white),
      );
    }

    final (bg, fg, border, borderWidth) = switch (state) {
      _FirstWeightStepState.current => (
          AppTheme.primary600.withValues(alpha: 0.12),
          AppTheme.primary600,
          AppTheme.primary600,
          2.0,
        ),
      _FirstWeightStepState.upcoming => (
          AppTheme.gray100,
          AppTheme.gray500,
          AppTheme.gray300,
          1.0,
        ),
      _FirstWeightStepState.done => (
          AppTheme.success.withValues(alpha: 0.2),
          AppTheme.successDark,
          AppTheme.successDark,
          1.0,
        ),
    };

    Widget icon = Icon(step.icon, size: 15, color: fg);

    if (state == _FirstWeightStepState.current) {
      icon = _PulsingStepIcon(child: icon);
    }

    return Container(
      width: _indicatorSize,
      height: _indicatorSize,
      decoration: BoxDecoration(
        color: bg,
        shape: BoxShape.circle,
        border: Border.all(color: border, width: borderWidth),
      ),
      child: Center(child: icon),
    );
  }
}

class _PulsingStepIcon extends StatefulWidget {
  const _PulsingStepIcon({required this.child});

  final Widget child;

  @override
  State<_PulsingStepIcon> createState() => _PulsingStepIconState();
}

class _PulsingStepIconState extends State<_PulsingStepIcon>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _scale;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..repeat(reverse: true);
    _scale = Tween<double>(begin: 0.92, end: 1.08).animate(
      CurvedAnimation(parent: _controller, curve: Curves.easeInOut),
    );
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(scale: _scale, child: widget.child);
  }
}

class _FirstWeightStepConnector extends StatelessWidget {
  const _FirstWeightStepConnector({
    required this.left,
    required this.right,
    required this.leftIndex,
    required this.firstIncomplete,
  });

  final _StepUi left;
  final _StepUi right;
  final int leftIndex;
  final int firstIncomplete;

  bool get _animate =>
      leftIndex == firstIncomplete && !left.done && !right.done;

  Color _color() {
    if (left.done) {
      return AppTheme.success;
    }
    if (_animate) {
      return AppTheme.primary600;
    }
    return AppTheme.gray300;
  }

  @override
  Widget build(BuildContext context) {
    final color = _color();
    if (!_animate) {
      return SizedBox(
        height: 2,
        width: double.infinity,
        child: ColoredBox(color: color),
      );
    }
    return _FirstWeightPulseConnector(color: color);
  }
}

class _FirstWeightPulseConnector extends StatefulWidget {
  const _FirstWeightPulseConnector({required this.color});

  final Color color;

  @override
  State<_FirstWeightPulseConnector> createState() =>
      _FirstWeightPulseConnectorState();
}

class _FirstWeightPulseConnectorState extends State<_FirstWeightPulseConnector>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2800),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return LayoutBuilder(
          builder: (context, constraints) {
            final width = constraints.maxWidth;
            final pulseWidth = width * 0.38;
            final left = (width + pulseWidth) * _controller.value - pulseWidth;
            return Container(
              height: 2,
              width: double.infinity,
              clipBehavior: Clip.hardEdge,
              decoration: BoxDecoration(
                color: widget.color.withValues(alpha: 0.18),
                borderRadius: BorderRadius.circular(1),
              ),
              child: Stack(
                children: [
                  Positioned(
                    left: left,
                    width: pulseWidth,
                    top: 0,
                    bottom: 0,
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        color: widget.color,
                        borderRadius: BorderRadius.circular(1),
                      ),
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }
}

class _StepUi {
  const _StepUi({
    required this.label,
    required this.icon,
    required this.done,
  });

  final String label;
  final IconData icon;
  final bool done;
}
