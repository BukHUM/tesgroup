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
    final caption = firstIncomplete < 0
        ? 'ครบทุกขั้นตอนแล้ว'
        : 'ขั้นตอนที่ ${currentIndex + 1} จาก ${steps.length}';

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AnimatedSwitcher(
            duration: const Duration(milliseconds: 280),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            transitionBuilder: (child, animation) {
              return FadeTransition(
                opacity: animation,
                child: SlideTransition(
                  position: Tween<Offset>(
                    begin: const Offset(0, 0.2),
                    end: Offset.zero,
                  ).animate(animation),
                  child: child,
                ),
              );
            },
            child: Text(
              caption,
              key: ValueKey<String>(caption),
              textAlign: TextAlign.center,
              style: AppTheme.prompt(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: AppTheme.primary700,
              ),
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
                        stepIndex: i,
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
                  child: AnimatedDefaultTextStyle(
                    duration: const Duration(milliseconds: 240),
                    curve: Curves.easeOutCubic,
                    style: AppTheme.prompt(
                      fontSize: 11,
                      color: switch (_stateFor(i, steps, firstIncomplete)) {
                        _FirstWeightStepState.done => AppTheme.successDark,
                        _FirstWeightStepState.current => AppTheme.primary600,
                        _FirstWeightStepState.upcoming => AppTheme.gray500,
                      },
                      fontWeight: i == currentIndex && !steps[i].done
                          ? FontWeight.w700
                          : FontWeight.w400,
                      height: 1.2,
                    ),
                    child: Text(
                      steps[i].label,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                    ),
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

  Widget _stepIndicator(
    _StepUi step,
    _FirstWeightStepState state, {
    required int stepIndex,
  }) {
    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 320),
      switchInCurve: Curves.easeOutBack,
      switchOutCurve: Curves.easeInCubic,
      child: switch (state) {
        _FirstWeightStepState.done => _DoneStepBubble(
            key: ValueKey('done-$stepIndex'),
            size: _indicatorSize,
          ),
        _FirstWeightStepState.current => _CurrentStepBubble(
            key: ValueKey('current-$stepIndex'),
            size: _indicatorSize,
            icon: step.icon,
          ),
        _FirstWeightStepState.upcoming => _UpcomingStepBubble(
            key: ValueKey('upcoming-$stepIndex'),
            size: _indicatorSize,
            icon: step.icon,
          ),
      },
    );
  }
}

class _DoneStepBubble extends StatefulWidget {
  const _DoneStepBubble({super.key, required this.size});

  final double size;

  @override
  State<_DoneStepBubble> createState() => _DoneStepBubbleState();
}

class _DoneStepBubbleState extends State<_DoneStepBubble>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _scale;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 420),
    );
    _scale = CurvedAnimation(parent: _controller, curve: Curves.elasticOut);
    _controller.forward();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: Tween<double>(begin: 0.35, end: 1).animate(_scale),
      child: Container(
        width: widget.size,
        height: widget.size,
        decoration: const BoxDecoration(
          color: AppTheme.success,
          shape: BoxShape.circle,
        ),
        child: const Icon(Icons.check, size: 16, color: Colors.white),
      ),
    );
  }
}

class _CurrentStepBubble extends StatefulWidget {
  const _CurrentStepBubble({
    super.key,
    required this.size,
    required this.icon,
  });

  final double size;
  final IconData icon;

  @override
  State<_CurrentStepBubble> createState() => _CurrentStepBubbleState();
}

class _CurrentStepBubbleState extends State<_CurrentStepBubble>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<double> _pulse;
  late final Animation<double> _ring;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1400),
    )..repeat(reverse: true);
    _pulse = Tween<double>(begin: 0.94, end: 1.06).animate(
      CurvedAnimation(parent: _controller, curve: Curves.easeInOut),
    );
    _ring = Tween<double>(begin: 0.82, end: 1.18).animate(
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
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return SizedBox(
          width: widget.size,
          height: widget.size,
          child: Stack(
            alignment: Alignment.center,
            children: [
              Transform.scale(
                scale: _ring.value,
                child: Container(
                  width: widget.size,
                  height: widget.size,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: AppTheme.primary400.withValues(alpha: 0.45),
                      width: 2,
                    ),
                  ),
                ),
              ),
              Transform.scale(
                scale: _pulse.value,
                child: Container(
                  width: widget.size,
                  height: widget.size,
                  decoration: BoxDecoration(
                    color: AppTheme.primary600.withValues(alpha: 0.14),
                    shape: BoxShape.circle,
                    border: Border.all(color: AppTheme.primary600, width: 2),
                  ),
                  child: Icon(
                    widget.icon,
                    size: 15,
                    color: AppTheme.primary600,
                  ),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _UpcomingStepBubble extends StatelessWidget {
  const _UpcomingStepBubble({
    super.key,
    required this.size,
    required this.icon,
  });

  final double size;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: AppTheme.gray100,
        shape: BoxShape.circle,
        border: Border.all(color: AppTheme.gray300),
      ),
      child: Icon(icon, size: 15, color: AppTheme.gray500),
    );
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

  @override
  Widget build(BuildContext context) {
    final targetColor = left.done
        ? AppTheme.success
        : (_animate ? AppTheme.primary600 : AppTheme.gray300);

    return AnimatedContainer(
      duration: const Duration(milliseconds: 360),
      curve: Curves.easeOutCubic,
      height: 2,
      width: double.infinity,
      child: _animate
          ? _FirstWeightPulseConnector(color: targetColor)
          : ColoredBox(color: targetColor),
    );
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
      duration: const Duration(milliseconds: 2200),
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
            final pulseWidth = width * 0.42;
            final left = (width + pulseWidth) * _controller.value - pulseWidth;
            return Container(
              width: double.infinity,
              clipBehavior: Clip.hardEdge,
              decoration: BoxDecoration(
                color: widget.color.withValues(alpha: 0.16),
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
