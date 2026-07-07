import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/factory_visit/factory_visit_wizard_phase.dart';

void main() {
  group('FactoryVisitWizardPhase', () {
    test('arrived visit needs gross first', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'arrived',
        'status_label': 'รับรถเข้า',
      });
      expect(phase.activeStep, 1);
      expect(phase.needsGross, isTrue);
      expect(phase.needsUnload, isFalse);
      expect(phase.weighingComplete, isFalse);
    });

    test('gross weighed enables unload step', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'gross_weighed',
        'gross_weight_kg': 5200,
      });
      expect(phase.activeStep, 2);
      expect(phase.needsUnload, isTrue);
      expect(phase.needsTare, isTrue);
    });

    test('gross recorded with arrived status still enables unload (web parity)', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'arrived',
        'gross_weight_kg': 5200,
      });
      expect(phase.needsUnload, isTrue);
      expect(phase.activeStep, 2);
    });

    test('unloaded still enables tare step', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'unloaded',
        'gross_weight_kg': 5200,
      });
      expect(phase.activeStep, 3);
      expect(phase.needsUnload, isFalse);
      expect(phase.needsTare, isTrue);
    });

    test('pending approval is complete for driver', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'pending_approval',
        'gross_weight_kg': 5200,
        'tare_weight_kg': 1800,
        'net_weight_kg': 3400,
        'sum_waste_weight_kg': 3500,
        'weight_delta_kg': -100,
      });
      expect(phase.weighingComplete, isTrue);
      expect(phase.awaitingApproval, isTrue);
      expect(phase.activeStep, 4);
      expect(phase.binsDroppedAtFactory, isTrue);
    });

    test('gross weighed has not dropped bins at factory yet', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'gross_weighed',
        'gross_weight_kg': 5200,
      });
      expect(phase.binsDroppedAtFactory, isFalse);
    });

    test('grossLikelyWrong when gross equals collected waste sum', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'unloaded',
        'gross_weight_kg': 134.56,
        'sum_waste_weight_kg': 134.56,
        'sum_bin_weight_kg': 0,
      });
      expect(phase.grossLikelyWrong, isTrue);
      expect(phase.canCorrectGross, isTrue);
      expect(phase.needsTare, isTrue);
    });

    test('canCorrectGross false after tare saved', () {
      final phase = FactoryVisitWizardPhase({
        'status': 'pending_approval',
        'gross_weight_kg': 5200,
        'tare_weight_kg': 1800,
      });
      expect(phase.canCorrectGross, isFalse);
    });
  });
}
