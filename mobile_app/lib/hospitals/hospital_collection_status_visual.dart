import 'package:flutter/material.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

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

    if (d.isCompleted || status == 'completed') {
      return _completed();
    }
    if (status == 'en_route_factory') {
      return _enRouteFactory(d);
    }
    if (status == 'in_progress' || d.hasCheckedIn) {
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

  static HospitalCollectionStatusVisual _completed() {
    return HospitalCollectionStatusVisual(
      phase: 'completed',
      label: 'เสร็จสิ้น',
      backgroundColor: _softBg(AppTheme.successContainer),
      borderColor: _softBorder(AppTheme.successDark),
      accentColor: AppTheme.successDark,
      icon: Icons.check_circle_rounded,
    );
  }

  static HospitalCollectionStatusVisual _enRouteFactory(HospitalsModel d) {
    return HospitalCollectionStatusVisual(
      phase: 'en_route_factory',
      label: 'ไปโรงกำจัด',
      backgroundColor: _softBg(AppTheme.primary100),
      borderColor: _softBorder(AppTheme.primary700),
      accentColor: AppTheme.primary800,
      icon: Icons.local_shipping_rounded,
      steps: _flowSteps(d, currentIndex: 3),
    );
  }

  static HospitalCollectionStatusVisual _checkedIn(HospitalsModel d) {
    return HospitalCollectionStatusVisual(
      phase: 'in_progress',
      label: 'เช็คอินแล้ว',
      backgroundColor: _softBg(AppTheme.warningContainer),
      borderColor: _softBorder(AppTheme.warningDark),
      accentColor: AppTheme.warningDark,
      icon: Icons.place_rounded,
      steps: _flowSteps(d, currentIndex: 2),
    );
  }

  static HospitalCollectionStatusVisual _departing(HospitalsModel d) {
    return HospitalCollectionStatusVisual(
      phase: 'departing',
      label: 'กำลังเดินทาง',
      backgroundColor: _softBg(AppTheme.primary100),
      borderColor: _softBorder(AppTheme.primary700),
      accentColor: AppTheme.primary700,
      icon: Icons.directions_car_rounded,
      steps: _flowSteps(d, currentIndex: 1),
    );
  }

  static HospitalCollectionStatusVisual _scheduledDuePending() {
    return HospitalCollectionStatusVisual(
      phase: 'scheduled_due',
      label: 'ต้องเข้าตามกำหนด',
      backgroundColor: _softBg(const Color(0xFFFFEBEE)),
      borderColor: _softBorder(const Color(0xFFC62828)),
      accentColor: const Color(0xFFC62828),
      icon: Icons.event_available_rounded,
    );
  }

  static HospitalCollectionStatusVisual _backlogPending() {
    return HospitalCollectionStatusVisual(
      phase: 'backlog',
      label: 'งานค้าง',
      backgroundColor: _softBg(const Color(0xFFE8EAF6)),
      borderColor: _softBorder(const Color(0xFF3949AB)),
      accentColor: const Color(0xFF3949AB),
      icon: Icons.history_rounded,
    );
  }

  static HospitalCollectionStatusVisual _todayRemaining() {
    return HospitalCollectionStatusVisual(
      phase: 'pending',
      label: 'คงเหลือ',
      backgroundColor: _softBg(const Color(0xFFE3F2FD)),
      borderColor: _softBorder(AppTheme.primary600),
      accentColor: AppTheme.primary700,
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

  @override
  Widget build(BuildContext context) {
    if (steps.isEmpty) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Row(
        children: [
          for (var i = 0; i < steps.length; i++) ...[
            if (i > 0)
              Expanded(
                child: Align(
                  alignment: Alignment.topCenter,
                  child: Padding(
                    padding: const EdgeInsets.only(top: 11),
                    child: Container(
                      height: 2,
                      color: _connectorColor(steps[i - 1], steps[i]),
                    ),
                  ),
                ),
              ),
            _StepNode(step: steps[i]),
          ],
        ],
      ),
    );
  }

  Color _connectorColor(
    HospitalCollectionStatusStep left,
    HospitalCollectionStatusStep right,
  ) {
    if (left.state == HospitalCollectionStepState.done) {
      return AppTheme.success.withValues(alpha: 0.55);
    }
    if (left.state == HospitalCollectionStepState.current) {
      return left.state == HospitalCollectionStepState.current
          ? AppTheme.primary500.withValues(alpha: 0.45)
          : AppTheme.gray300;
    }
    return AppTheme.gray300;
  }
}

class _StepNode extends StatelessWidget {
  const _StepNode({required this.step});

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
          AppTheme.primary100,
          AppTheme.primary800,
          AppTheme.primary700,
        ),
      HospitalCollectionStepState.upcoming => (
          AppTheme.gray100,
          AppTheme.gray500,
          AppTheme.gray300,
        ),
    };

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 24,
          height: 24,
          decoration: BoxDecoration(
            color: bg,
            shape: BoxShape.circle,
            border: Border.all(color: border, width: step.state == HospitalCollectionStepState.current ? 2 : 1),
          ),
          child: Icon(step.icon, size: 13, color: fg),
        ),
        const SizedBox(height: 2),
        Text(
          step.label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: AppTheme.prompt(
            fontSize: 9,
            height: 1.1,
            fontWeight: step.state == HospitalCollectionStepState.current
                ? FontWeight.w600
                : FontWeight.w500,
            color: fg,
          ),
        ),
      ],
    );
  }
}
