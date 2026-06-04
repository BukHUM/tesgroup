import 'package:flutterapp/empscan/empscan.model.dart';
import 'package:flutterapp/hospitals/hospitals.model.dart';

/// Inputs for [HospTransctionCtrl.saveTankChangeToCAR] (decoupled from the page widget).
class HosptransectionTankChangeHost {
  const HosptransectionTankChangeHost({
    required this.parameters,
    required this.resultTransectionEMP,
  });

  final HospitalsModel parameters;
  final ResultTransectionEMP resultTransectionEMP;
}
