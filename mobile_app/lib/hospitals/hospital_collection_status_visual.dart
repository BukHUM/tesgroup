import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

/// สีชุดเดียวกับ [HomeCollectionStatsGrid] — การ์ดรายการใช้โทนเดียวกับ stats
class HospitalCollectionStatColors {
  HospitalCollectionStatColors._();

  static const Color inProgressBg = Color(0xFFFFCC80);
  static const Color inProgressAccent = AppTheme.warningDark;
  static const Color completedBg = Color(0xFFC5E1A5);
  static const Color completedAccent = AppTheme.successDark;
  static const Color remainingBg = Color(0xFF90CAF9);
  static const Color remainingAccent = AppTheme.primary800;
  static const Color scheduledDueBg = Color(0xFFEF9A9A);
  static const Color scheduledDueAccent = Color(0xFFC62828);
  static const Color backlogBg = Color(0xFF9FA8DA);
  static const Color backlogAccent = Color(0xFF3949AB);
}

/// สี/ไอคอน/ขั้นตอนย่อย — สอดคล้อง [docs/MOBILE_COLLECTION_STATUS.md] และการ์ดสถิติ hub
class HospitalCollectionStatusVisual {
  const HospitalCollectionStatusVisual({
    required this.phase,
    required this.label,
    required this.backgroundColor,
    required this.borderColor,
    required this.accentColor,
    required this.icon,
    this.steps = const [],
  });

  final String phase;
  final String label;
  final Color backgroundColor;
  final Color borderColor;
  final Color accentColor;
  final IconData icon;
  final List<HospitalCollectionStatusStep> steps;

  bool get showStepRow => steps.isNotEmpty;

  /// งานคงเหลือวันนี้ — ใช้สีการ์ดอย่างเดียว ไม่แสดงป้ายข้อความ
  bool get showStatusChip => phase != 'pending';

  static HospitalCollectionStatusVisual forModel(HospitalsModel d) {
    final status = d.status.trim().toLowerCase();

    // มุมคนขับ: ชั่งทั้งคันเสร็จแล้ว = เสร็จสิ้น (รอโรงอนุมัติก็ได้)
    if (d.isDriverStatsCompleted || status == 'completed') {
      return _completed(awaitingFactoryApproval: d.factoryWeighingComplete && !d.isCompleted);
    }
    if (status == 'en_route_factory') {
      return _enRouteFactory(d);
    }
    if (status == 'in_progress' || d.hasCheckedIn) {
      if (d.cancelRequest?.isPending == true) {
        return _cancelPending(d);
      }
      return _checkedIn(d);
    }
    if (status == 'departing' || d.hasDeparted) {
      return _departing(d);
    }
    if (d.scheduledDueStat) {
      return _scheduledDuePending();
    }
    if (d.isScheduledGroup || d.pendingBacklogStat) {
      return _backlogPending();
    }
    return _todayRemaining();
  }

  static Color _softBg(Color tone) =>
      Color.lerp(tone, Colors.white, 0.88) ?? Colors.white;

  static Color _softBorder(Color tone) =>
      Color.lerp(tone, AppTheme.gray200, 0.35) ?? AppTheme.gray200;

  static HospitalCollectionStatusVisual _fromStatTone({
    required String phase,
    required String label,
    required Color toneBg,
    required Color toneAccent,
    required IconData icon,
    List<HospitalCollectionStatusStep> steps = const [],
  }) {
    return HospitalCollectionStatusVisual(
      phase: phase,
      label: label,
      backgroundColor: _softBg(toneBg),
      borderColor: _softBorder(toneAccent),
      accentColor: toneAccent,
      icon: icon,
      steps: steps,
    );
  }

  /// กำลังดำเนินการ — ทุกขั้นย่อยใช้สีส้มเดียวกับ stats card
  static HospitalCollectionStatusVisual _inProgressPhase({
    required String phase,
    required String label,
    required IconData icon,
    required List<HospitalCollectionStatusStep> steps,
  }) {
    return _fromStatTone(
      phase: phase,
      label: label,
      toneBg: HospitalCollectionStatColors.inProgressBg,
      toneAccent: HospitalCollectionStatColors.inProgressAccent,
      icon: icon,
      steps: steps,
    );
  }

  static HospitalCollectionStatusVisual _completed({
    bool awaitingFactoryApproval = false,
  }) {
    return _fromStatTone(
      phase: 'completed',
      label: awaitingFactoryApproval ? 'เสร็จสิ้น (รออนุมัติ)' : 'เสร็จสิ้น',
      toneBg: HospitalCollectionStatColors.completedBg,
      toneAccent: HospitalCollectionStatColors.completedAccent,
      icon: Icons.check_circle_rounded,
    );
  }

  static HospitalCollectionStatusVisual _enRouteFactory(HospitalsModel d) {
    return _inProgressPhase(
      phase: 'en_route_factory',
      label: 'ไปโรงกำจัด',
      icon: Icons.local_shipping_rounded,
      steps: _flowSteps(d, currentIndex: 3),
    );
  }

  static HospitalCollectionStatusVisual _checkedIn(HospitalsModel d) {
    return _inProgressPhase(
      phase: 'in_progress',
      label: 'เช็คอินแล้ว',
      icon: Icons.place_rounded,
      steps: _flowSteps(d, currentIndex: 2),
    );
  }

  static HospitalCollectionStatusVisual _cancelPending(HospitalsModel d) {
    return _fromStatTone(
      phase: 'cancel_pending',
      label: 'รออนุมัติยกเลิก',
      toneBg: HospitalCollectionStatColors.scheduledDueBg,
      toneAccent: HospitalCollectionStatColors.scheduledDueAccent,
      icon: Icons.hourglass_top_rounded,
      steps: _flowSteps(d, currentIndex: 2),
    );
  }

  static HospitalCollectionStatusVisual _departing(HospitalsModel d) {
    return _inProgressPhase(
      phase: 'departing',
      label: 'กำลังเดินทาง',
      icon: Icons.directions_car_rounded,
      steps: _flowSteps(d, currentIndex: 1),
    );
  }

  static HospitalCollectionStatusVisual _scheduledDuePending() {
    return _fromStatTone(
      phase: 'scheduled_due',
      label: 'ต้องเข้าตามกำหนด',
      toneBg: HospitalCollectionStatColors.scheduledDueBg,
      toneAccent: HospitalCollectionStatColors.scheduledDueAccent,
      icon: Icons.event_available_rounded,
    );
  }

  static HospitalCollectionStatusVisual _backlogPending() {
    return _fromStatTone(
      phase: 'backlog',
      label: 'งานค้าง',
      toneBg: HospitalCollectionStatColors.backlogBg,
      toneAccent: HospitalCollectionStatColors.backlogAccent,
      icon: Icons.history_rounded,
    );
  }

  static HospitalCollectionStatusVisual _todayRemaining() {
    return _fromStatTone(
      phase: 'pending',
      label: 'คงเหลือ',
      toneBg: HospitalCollectionStatColors.remainingBg,
      toneAccent: HospitalCollectionStatColors.remainingAccent,
      icon: Icons.pending_actions_rounded,
    );
  }

  /// ขั้นตอนภาคสนาม: ออกเดินทาง → เช็คอิน → เช็คเอาท์ → โรงกำจัด
  static List<HospitalCollectionStatusStep> _flowSteps(
    HospitalsModel d, {
    required int currentIndex,
  }) {
    return [
      HospitalCollectionStatusStep(
        label: 'เดินทาง',
        icon: Icons.directions_car_rounded,
        state: _stepState(1, currentIndex),
      ),
      HospitalCollectionStatusStep(
        label: 'เช็คอิน',
        icon: Icons.login_rounded,
        state: _stepState(2, currentIndex),
      ),
      HospitalCollectionStatusStep(
        label: 'เช็คเอาท์',
        icon: Icons.logout_rounded,
        state: _stepState(3, currentIndex),
      ),
      HospitalCollectionStatusStep(
        label: 'ศูนย์กำจัด',
        icon: Icons.factory_rounded,
        state: _stepState(4, currentIndex),
      ),
    ];
  }

  static HospitalCollectionStepState _stepState(int stepIndex, int currentIndex) {
    if (stepIndex < currentIndex) {
      return HospitalCollectionStepState.done;
    }
    if (stepIndex == currentIndex) {
      return HospitalCollectionStepState.current;
    }
    return HospitalCollectionStepState.upcoming;
  }
}

enum HospitalCollectionStepState { upcoming, current, done }

class HospitalCollectionStatusStep {
  const HospitalCollectionStatusStep({
    required this.label,
    required this.icon,
    required this.state,
  });

  final String label;
  final IconData icon;
  final HospitalCollectionStepState state;
}

/// ไอคอนวงกลมด้านซ้ายการ์ด
class HospitalCollectionStatusLeading extends StatelessWidget {
  const HospitalCollectionStatusLeading({super.key, required this.visual});

  final HospitalCollectionStatusVisual visual;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 32,
      height: 32,
      decoration: BoxDecoration(
        color: visual.accentColor.withValues(alpha: 0.1),
        shape: BoxShape.circle,
        border: Border.all(color: visual.accentColor.withValues(alpha: 0.28)),
      ),
      child: Icon(visual.icon, color: visual.accentColor, size: 18),
    );
  }
}

/// ป้ายสถานะหลัก
class HospitalCollectionStatusChip extends StatelessWidget {
  const HospitalCollectionStatusChip({super.key, required this.visual});

  final HospitalCollectionStatusVisual visual;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: visual.accentColor.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: visual.accentColor.withValues(alpha: 0.35)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(visual.icon, size: 14, color: visual.accentColor),
          const SizedBox(width: 4),
          Text(
            visual.label,
            style: AppTheme.prompt(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: visual.accentColor,
            ),
          ),
        ],
      ),
    );
  }
}

/// แถบขั้นตอนย่อย (กำลังดำเนินการ)
class HospitalCollectionStatusStepRow extends StatelessWidget {
  const HospitalCollectionStatusStepRow({super.key, required this.steps});

  final List<HospitalCollectionStatusStep> steps;

  static const double _indicatorSize = 24;

  @override
  Widget build(BuildContext context) {
    if (steps.isEmpty) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              for (var i = 0; i < steps.length; i++) ...[
                if (i > 0)
                  Expanded(
                    child: _StepConnector(
                      left: steps[i - 1],
                      right: steps[i],
                    ),
                  ),
                _StepNodeIcon(step: steps[i]),
              ],
            ],
          ),
          const SizedBox(height: 2),
          Row(
            children: [
              for (final step in steps)
                Expanded(
                  child: Text(
                    step.label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    textAlign: TextAlign.center,
                    style: AppTheme.prompt(
                      fontSize: 9,
                      height: 1.1,
                      fontWeight:
                          step.state == HospitalCollectionStepState.current
                              ? FontWeight.w600
                              : FontWeight.w500,
                      color: _stepLabelColor(step.state),
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Color _stepLabelColor(HospitalCollectionStepState state) {
    return switch (state) {
      HospitalCollectionStepState.done => AppTheme.successDark,
      HospitalCollectionStepState.current =>
        HospitalCollectionStatColors.inProgressAccent,
      HospitalCollectionStepState.upcoming => AppTheme.gray500,
    };
  }
}

class _StepNodeIcon extends StatelessWidget {
  const _StepNodeIcon({required this.step});

  final HospitalCollectionStatusStep step;

  @override
  Widget build(BuildContext context) {
    final (bg, fg, border) = switch (step.state) {
      HospitalCollectionStepState.done => (
          AppTheme.success.withValues(alpha: 0.2),
          AppTheme.successDark,
          AppTheme.successDark,
        ),
      HospitalCollectionStepState.current => (
          HospitalCollectionStatColors.inProgressBg.withValues(alpha: 0.45),
          HospitalCollectionStatColors.inProgressAccent,
          HospitalCollectionStatColors.inProgressAccent,
        ),
      HospitalCollectionStepState.upcoming => (
          AppTheme.gray100,
          AppTheme.gray500,
          AppTheme.gray300,
        ),
    };

    return Container(
      width: HospitalCollectionStatusStepRow._indicatorSize,
      height: HospitalCollectionStatusStepRow._indicatorSize,
      decoration: BoxDecoration(
        color: bg,
        shape: BoxShape.circle,
        border: Border.all(
          color: border,
          width: step.state == HospitalCollectionStepState.current ? 2 : 1,
        ),
      ),
      child: Icon(step.icon, size: 13, color: fg),
    );
  }
}

/// เส้นเชื่อมขั้นตอน — ขยับเมื่อกำลังอยู่ขั้นปัจจุบันและมีขั้นถัดไป
class _StepConnector extends StatelessWidget {
  const _StepConnector({required this.left, required this.right});

  final HospitalCollectionStatusStep left;
  final HospitalCollectionStatusStep right;

  bool get _animate =>
      left.state == HospitalCollectionStepState.current &&
      right.state == HospitalCollectionStepState.upcoming;

  Color _color() {
    if (left.state == HospitalCollectionStepState.done) {
      return AppTheme.success.withValues(alpha: 0.55);
    }
    if (left.state == HospitalCollectionStepState.current) {
      return HospitalCollectionStatColors.inProgressAccent;
    }
    return AppTheme.gray300;
  }

  @override
  Widget build(BuildContext context) {
    final color = _color();
    if (!_animate) {
      return Container(
        height: 2,
        color: color.withValues(alpha: 0.45),
      );
    }
    return _SlowPulseConnector(color: color);
  }
}

/// แอนิเมชันเส้นเชื่อม — ช้ากว่า LinearProgressIndicator เริ่มต้น
class _SlowPulseConnector extends StatefulWidget {
  const _SlowPulseConnector({required this.color});

  final Color color;

  @override
  State<_SlowPulseConnector> createState() => _SlowPulseConnectorState();
}

class _SlowPulseConnectorState extends State<_SlowPulseConnector>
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
