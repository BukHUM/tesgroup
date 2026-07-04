import 'package:flutter/material.dart';
import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospital_tank_count_label.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';
import 'package:flutterapp/theme/app_theme.dart';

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
    final dropped = int.tryParse(parameters.tankhos.trim()) ?? 0;
    var target = int.tryParse(parameters.qty.trim()) ?? 0;
    if (target < dropped) {
      target = dropped;
    }
    return target > 0 && dropped >= target;
  }

  static bool weighDone(ResultTransectionEMP emp, int weighedTankCount) {
    if (emp.sumwg > 0) {
      return true;
    }
    return weighedTankCount > 0;
  }

  @override
  Widget build(BuildContext context) {
    final steps = <_StepUi>[
      _StepUi(
        label: 'นำถังลง',
        icon: Icons.move_down_rounded,
        done: unloadDone(parameters),
        detail: hospitalTankCountLabel(parameters),
      ),
      _StepUi(
        label: 'ชั่ง',
        icon: Icons.scale_rounded,
        done: weighDone(emp, weighedTankCount),
        detail: weighedTankCount > 0 ? '$weighedTankCount ถัง' : null,
      ),
      _StepUi(
        label: 'รูป',
        icon: Icons.photo_camera_outlined,
        done: emp.photosComplete,
        detail: null,
      ),
      _StepUi(
        label: 'PIN',
        icon: Icons.pin_outlined,
        done: emp.customerConfirmed || emp.hossign == 'Y',
        detail: null,
      ),
    ];

    final firstIncomplete = steps.indexWhere((s) => !s.done);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
      child: Row(
        children: [
          for (var i = 0; i < steps.length; i++)
            Expanded(
              child: _stepColumn(
                step: steps[i],
                state: steps[i].done
                    ? _HospitalWorkStepState.done
                    : i == firstIncomplete
                        ? _HospitalWorkStepState.current
                        : _HospitalWorkStepState.upcoming,
                leftLineDone: i > 0 && steps[i - 1].done,
                rightLineDone: i < steps.length - 1 && steps[i].done,
                showLeftLine: i > 0,
                showRightLine: i < steps.length - 1,
              ),
            ),
        ],
      ),
    );
  }

  Widget _stepColumn({
    required _StepUi step,
    required _HospitalWorkStepState state,
    required bool leftLineDone,
    required bool rightLineDone,
    required bool showLeftLine,
    required bool showRightLine,
  }) {
    final labelColor = switch (state) {
      _HospitalWorkStepState.done => AppTheme.successDark,
      _HospitalWorkStepState.current => AppTheme.primary600,
      _HospitalWorkStepState.upcoming => AppTheme.gray500,
    };

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          crossAxisAlignment: CrossAxisAlignment.center,
          children: [
            Expanded(
              child: showLeftLine
                  ? _connectorLine(leftLineDone)
                  : const SizedBox.shrink(),
            ),
            _stepIndicator(step, state),
            Expanded(
              child: showRightLine
                  ? _connectorLine(rightLineDone)
                  : const SizedBox.shrink(),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          step.label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          textAlign: TextAlign.center,
          style: AppTheme.prompt(
            fontSize: 11,
            color: labelColor,
            fontWeight: state == _HospitalWorkStepState.current
                ? FontWeight.w600
                : FontWeight.w400,
          ),
        ),
        if (step.detail != null && step.detail!.isNotEmpty)
          Text(
            step.detail!,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            textAlign: TextAlign.center,
            style: AppTheme.prompt(fontSize: 10, color: AppTheme.gray600),
          ),
      ],
    );
  }

  Widget _connectorLine(bool done) {
    return Container(
      height: 2,
      margin: const EdgeInsets.symmetric(horizontal: 2),
      color: done ? AppTheme.success : AppTheme.gray300,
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
