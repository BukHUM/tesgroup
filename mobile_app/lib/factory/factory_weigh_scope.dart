import 'package:flutterapp/hospitals/hospitals.model.dart';

/// One car + factory group that can open a single factory visit.
class FactoryWeighScope {
  const FactoryWeighScope({
    required this.carId,
    required this.factoryId,
    required this.items,
  });

  final int carId;
  final int factoryId;
  final List<HospitalsModel> items;

  String get factoryName {
    for (final d in items) {
      final name = d.factoryname.trim();
      if (name.isNotEmpty) return name;
    }
    return 'โรง #$factoryId';
  }

  String get carNo {
    for (final d in items) {
      final no = d.carno.trim();
      if (no.isNotEmpty) return no;
    }
    return 'รถ #$carId';
  }

  List<int> get transactionIds => items
      .map((d) => int.tryParse(d.id) ?? 0)
      .where((id) => id > 0)
      .toList();
}

class FactoryWeighFactoryOption {
  const FactoryWeighFactoryOption({
    required this.factoryId,
    required this.factoryName,
    required this.itemCount,
    required this.carCount,
  });

  final int factoryId;
  final String factoryName;
  final int itemCount;
  final int carCount;
}

class FactoryWeighCarOption {
  const FactoryWeighCarOption({
    required this.carId,
    required this.carNo,
    required this.itemCount,
  });

  final int carId;
  final String carNo;
  final int itemCount;
}

/// All coherent car+factory groups in a FAC list (ordered by first appearance).
List<FactoryWeighScope> listFactoryWeighScopes(List<HospitalsModel> items) {
  final groups = <String, List<HospitalsModel>>{};
  final order = <String>[];
  for (final d in items) {
    final carId = int.tryParse(d.carid) ?? 0;
    final factoryId = int.tryParse(d.factoryid) ?? 0;
    if (carId <= 0 || factoryId <= 0) continue;
    final key = '$carId|$factoryId';
    if (!groups.containsKey(key)) {
      order.add(key);
      groups[key] = <HospitalsModel>[];
    }
    groups[key]!.add(d);
  }
  return [
    for (final key in order)
      FactoryWeighScope(
        carId: int.parse(key.split('|')[0]),
        factoryId: int.parse(key.split('|')[1]),
        items: groups[key]!,
      ),
  ];
}

bool factoryWeighNeedsScopeChooser(List<HospitalsModel> items) {
  final scopes = listFactoryWeighScopes(items);
  if (scopes.length <= 1) return false;
  final factories = <int>{};
  final cars = <int>{};
  for (final s in scopes) {
    factories.add(s.factoryId);
    cars.add(s.carId);
  }
  return factories.length > 1 || cars.length > 1;
}

List<FactoryWeighFactoryOption> listFactoryWeighFactoryOptions(
  List<HospitalsModel> items,
) {
  final scopes = listFactoryWeighScopes(items);
  final byFactory = <int, List<FactoryWeighScope>>{};
  final order = <int>[];
  for (final s in scopes) {
    if (!byFactory.containsKey(s.factoryId)) {
      order.add(s.factoryId);
      byFactory[s.factoryId] = <FactoryWeighScope>[];
    }
    byFactory[s.factoryId]!.add(s);
  }
  return [
    for (final id in order)
      FactoryWeighFactoryOption(
        factoryId: id,
        factoryName: byFactory[id]!.first.factoryName,
        itemCount: byFactory[id]!.fold<int>(0, (n, s) => n + s.items.length),
        carCount: byFactory[id]!.map((s) => s.carId).toSet().length,
      ),
  ];
}

List<FactoryWeighCarOption> listFactoryWeighCarOptions(
  List<HospitalsModel> items, {
  required int factoryId,
}) {
  final scopes = listFactoryWeighScopes(items)
      .where((s) => s.factoryId == factoryId)
      .toList();
  final byCar = <int, List<FactoryWeighScope>>{};
  final order = <int>[];
  for (final s in scopes) {
    if (!byCar.containsKey(s.carId)) {
      order.add(s.carId);
      byCar[s.carId] = <FactoryWeighScope>[];
    }
    byCar[s.carId]!.add(s);
  }
  return [
    for (final id in order)
      FactoryWeighCarOption(
        carId: id,
        carNo: byCar[id]!.first.carNo,
        itemCount: byCar[id]!.fold<int>(0, (n, s) => n + s.items.length),
      ),
  ];
}

/// Picks a coherent car+factory subset from a mixed FAC list.
///
/// Demo / admin lists often mix several cars or factories. The open-visit API
/// requires every transaction to match one car_id and factory_id.
FactoryWeighScope? resolveFactoryWeighScope({
  required List<HospitalsModel> items,
  int preferredCarId = 0,
  int preferredFactoryId = 0,
}) {
  final scopes = listFactoryWeighScopes(items);
  if (scopes.isEmpty) return null;

  if (preferredCarId > 0 && preferredFactoryId > 0) {
    for (final s in scopes) {
      if (s.carId == preferredCarId && s.factoryId == preferredFactoryId) {
        return s;
      }
    }
  }

  if (preferredFactoryId > 0) {
    final forFactory = scopes.where((s) => s.factoryId == preferredFactoryId);
    if (preferredCarId > 0) {
      for (final s in forFactory) {
        if (s.carId == preferredCarId) return s;
      }
    }
    FactoryWeighScope? best;
    for (final s in forFactory) {
      if (best == null || s.items.length > best.items.length) best = s;
    }
    if (best != null) return best;
  }

  if (preferredCarId > 0) {
    FactoryWeighScope? best;
    for (final s in scopes) {
      if (s.carId != preferredCarId) continue;
      if (best == null || s.items.length > best.items.length) best = s;
    }
    if (best != null) return best;
  }

  FactoryWeighScope? best;
  for (final s in scopes) {
    if (best == null || s.items.length > best.items.length) best = s;
  }
  return best;
}

/// After full-truck weigh for this car+factory, per-row Map/Unload/Weight are locked.
bool isFactoryItemActionsLocked({
  required HospitalsModel item,
  required List<HospitalsModel> allItems,
}) {
  if (item.factoryWeighingComplete) {
    return true;
  }
  final carId = int.tryParse(item.carid) ?? 0;
  final factoryId = int.tryParse(item.factoryid) ?? 0;
  if (carId <= 0 || factoryId <= 0) {
    return false;
  }
  return allItems.any((other) {
    if (!other.factoryWeighingComplete) return false;
    return (int.tryParse(other.carid) ?? 0) == carId &&
        (int.tryParse(other.factoryid) ?? 0) == factoryId;
  });
}
