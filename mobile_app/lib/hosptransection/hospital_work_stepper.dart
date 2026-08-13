import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/hosptransection/transaction_collection_mode.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/models/mobile_remote_config.dart';
import 'package:flutterapp/utils/mobile_sign_mode_policy.dart';

enum HospitalWorkStep {
  unloadTanks,
  weigh,
  photos,
  pin,
}

enum _HospitalWorkStepState { done, current, upcoming }

class HospitalWorkStepper extends StatelessWidget {
  const HospitalWorkStepper({
    super.key,
    required this.parameters,
    required this.emp,
    required this.weighedTankCount,
  });

  final HospitalsModel parameters;
  final ResultTransectionEMP emp;
  final int weighedTankCount;

  static const double _indicatorSize = 28;

  static bool unloadDone(HospitalsModel parameters) {
    final dropped = hospitalUnloadDropped(parameters);
    if (!hospitalHasQtyTarget(parameters)) {
      return dropped > 0;
    }
    return dropped >= hospitalUnloadTarget(parameters);
  }

  static bool weighDone(ResultTransectionEMP emp, int weighedTankCount) {
    if (emp.sumwg > 0) {
      return true;
    }
    return weighedTankCount > 0;
  }

  @override
  Widget build(BuildContext context) {
    final isBag = TransactionCollectionMode.isBagOnly(parameters.tankcar);
    final weighStep = _StepUi(
      label: isBag ? 'ชั่งถุง' : 'ชั่ง',
      icon: Icons.scale_rounded,
      done: weighDone(emp, weighedTankCount),
      detail: weighedTankCount > 0
          ? '${isBag ? parameters.qty.isNotEmpty ? parameters.qty : weighedTankCount : weighedTankCount} ${isBag ? 'ถุง' : 'ถัง'}'
          : null,
    );
    final photoStep = _StepUi(
      label: 'รูป',
      icon: Icons.photo_camera_outlined,
      done: emp.photosComplete,
      detail: emp.photoCount > 0
          ? '${emp.photoCount}/${emp.photosMax > 0 ? emp.photosMax : 5}'
          : (isBag ? 'ถุงแดง/กระเพาะ' : null),
    );
    final steps = <_StepUi>[
      if (!isBag)
        _StepUi(
          label: 'นำถังลง',
          icon: Icons.move_down_rounded,
          done: unloadDone(parameters),
          detail: hospitalTankCountLabel(parameters),
        ),
      // ถุง: ถ่ายรูปก่อนชั่ง — ถัง: ชั่งก่อนถ่ายรูป
      if (isBag) photoStep else weighStep,
      if (isBag) weighStep else photoStep,
      _StepUi(
        label: _customerStepLabel(),
        icon: _customerStepIcon(),
        done: MobileSignModePolicy.customerStepComplete(emp),
        detail: isBag && !MobileSignModePolicy.customerStepComplete(emp)
            ? 'ไม่บังคับ'
            : null,
      ),
    ];

    final firstIncomplete = steps.indexWhere((s) => !s.done);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          SizedBox(
            height: _indicatorSize,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                for (var i = 0; i < steps.length; i++) ...[
                  if (i > 0)
                    Expanded(
                      child: _WorkStepConnector(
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
                        steps[i].done
                            ? _HospitalWorkStepState.done
                            : i == firstIncomplete
                                ? _HospitalWorkStepState.current
                                : _HospitalWorkStepState.upcoming,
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
                  child: _stepLabels(
                    step: steps[i],
                    state: steps[i].done
                        ? _HospitalWorkStepState.done
                        : i == firstIncomplete
                            ? _HospitalWorkStepState.current
                            : _HospitalWorkStepState.upcoming,
                    emphasize: i == firstIncomplete && !steps[i].done,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  String _customerStepLabel() {
    return switch (MobileSignModePolicy.modeFor(SignSection.customer, emp: emp)) {
      MobileSignModes.modeSignature => 'ลงชื่อ',
      MobileSignModes.modeNone => 'ยืนยัน',
      _ => 'PIN',
    };
  }

  IconData _customerStepIcon() {
    return switch (MobileSignModePolicy.modeFor(SignSection.customer, emp: emp)) {
      MobileSignModes.modeSignature => Icons.draw_outlined,
      MobileSignModes.modeNone => Icons.verified_user_outlined,
      _ => Icons.pin_outlined,
    };
  }

  Widget _stepLabels({
    required _StepUi step,
    required _HospitalWorkStepState state,
    required bool emphasize,
  }) {
    final labelColor = switch (state) {
      _HospitalWorkStepState.done => AppTheme.successDark,
      _HospitalWorkStepState.current => AppTheme.primary600,
      _HospitalWorkStepState.upcoming => AppTheme.gray500,
    };

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          step.label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(
            fontSize: 11,
            color: labelColor,
            fontWeight: emphasize ? FontWeight.w600 : FontWeight.w400,
          ),
        ),
        if (step.detail != null && step.detail!.isNotEmpty)
          Text(
            step.detail!,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            textAlign: TextAlign.center,
            style: AppTheme.prompt(
              fontSize: 10,
              color: AppTheme.gray600,
            ),
          ),
      ],
    );
  }

  Widget _stepIndicator(_StepUi step, _HospitalWorkStepState state) {
    if (state == _HospitalWorkStepState.done) {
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
      _HospitalWorkStepState.current => (
          AppTheme.primary600.withValues(alpha: 0.12),
          AppTheme.primary600,
          AppTheme.primary600,
          2.0,
        ),
      _HospitalWorkStepState.upcoming => (
          AppTheme.gray100,
          AppTheme.gray500,
          AppTheme.gray300,
          1.0,
        ),
      _HospitalWorkStepState.done => (
          AppTheme.success.withValues(alpha: 0.2),
          AppTheme.successDark,
          AppTheme.successDark,
          1.0,
        ),
    };

    return Container(
      width: _indicatorSize,
      height: _indicatorSize,
      decoration: BoxDecoration(
        color: bg,
        shape: BoxShape.circle,
        border: Border.all(color: border, width: borderWidth),
      ),
      child: Icon(step.icon, size: 15, color: fg),
    );
  }
}

class _WorkStepConnector extends StatelessWidget {
  const _WorkStepConnector({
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
      leftIndex == firstIncomplete &&
      !left.done &&
      !right.done;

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
    return _WorkSlowPulseConnector(color: color);
  }
}

class _WorkSlowPulseConnector extends StatefulWidget {
  const _WorkSlowPulseConnector({required this.color});

  final Color color;

  @override
  State<_WorkSlowPulseConnector> createState() => _WorkSlowPulseConnectorState();
}

class _WorkSlowPulseConnectorState extends State<_WorkSlowPulseConnector>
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
    this.detail,
  });

  final String label;
  final IconData icon;
  final bool done;
  final String? detail;
}
