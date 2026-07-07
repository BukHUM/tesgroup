/// Weighing phase for a factory visit — mirrors web `factory-visits/show`.
class FactoryVisitWizardPhase {
  FactoryVisitWizardPhase(this.visit);

  final Map<String, dynamic> visit;

  String get status => '${visit['status'] ?? ''}';

  String get statusLabel =>
      '${visit['status_label'] ?? status}'.trim().isEmpty ? status : '${visit['status_label']}';

  double? _num(dynamic v) {
    if (v == null) return null;
    return double.tryParse('$v');
  }

  double? get grossKg => _num(visit['gross_weight_kg']);
  double? get tareKg => _num(visit['tare_weight_kg']);
  double? get netKg => _num(visit['net_weight_kg']);
  double? get sumWasteKg => _num(visit['sum_waste_weight_kg']);
  double? get sumTankKg => _num(visit['sum_tank_weight_kg']);
  double? get deltaKg => _num(visit['weight_delta_kg']);

  double? get sumCollectedKg {
    if (sumWasteKg == null && sumTankKg == null) return null;
    return (sumWasteKg ?? 0) + (sumTankKg ?? 0);
  }

  bool get needsGross => grossKg == null;

  bool get binsDroppedAtFactory => _pastUnload;

  bool get _pastUnload => const {
        'unloaded',
        'tare_weighed',
        'pending_approval',
        'approved',
        'closed',
      }.contains(status);

  /// Matches web `factory-visits/show`: unload when gross is recorded.
  bool get needsUnload => !needsGross && !_pastUnload;

  bool get needsTare => !needsGross && !weighingComplete;

  /// Gross equals collected waste sum — user likely entered waste weight, not scale.
  bool get grossLikelyWrong {
    final gross = grossKg;
    final collected = sumCollectedKg;
    if (gross == null || collected == null) {
      return false;
    }
    return gross <= collected + 0.01;
  }

  bool get canCorrectGross =>
      !needsGross && !weighingComplete && tareKg == null;

  /// Furthest step reached in the weighing flow (1=gross, 2=unload, 3=tare).
  int get furthestStep {
    if (needsGross) return 1;
    if (needsUnload) return 2;
    if (!weighingComplete) return 3;
    return 3;
  }

  /// Whether the user may open a previous step for correction before weighing is complete.
  bool canGoToStep(int step) =>
      !weighingComplete && step >= 1 && step <= 3 && step <= furthestStep;

  bool get canNavigateSteps => !weighingComplete && furthestStep > 1;

  bool get weighingComplete =>
      tareKg != null ||
      const {
        'tare_weighed',
        'pending_approval',
        'approved',
        'closed',
      }.contains(status);

  bool get awaitingApproval =>
      weighingComplete &&
      const {
        'tare_weighed',
        'pending_approval',
      }.contains(status);

  int get activeStep {
    if (needsGross) return 1;
    if (needsUnload) return 2;
    if (needsTare && !weighingComplete) return 3;
    return 4;
  }

  bool isStepDone(int step) => activeStep > step;

  bool isStepActive(int step) => activeStep == step;
}
