/// Helpers for backlog multi-select on the collection list.
class BacklogSelectionHelper {
  BacklogSelectionHelper._();

  static List<String> selectableIds(Iterable<String> ids) =>
      ids.map((e) => e.trim()).where((id) => id.isNotEmpty && id != 'null').toList();

  /// Whether every selectable visible id is currently selected.
  static bool isAllSelected({
    required Set<String> selected,
    required Iterable<String> visibleIds,
  }) {
    final ids = selectableIds(visibleIds);
    if (ids.isEmpty) {
      return false;
    }
    return ids.every(selected.contains);
  }

  /// Toggle select-all for the currently visible (loaded) rows.
  static Set<String> toggleSelectAll({
    required Set<String> selected,
    required Iterable<String> visibleIds,
  }) {
    final ids = selectableIds(visibleIds);
    if (ids.isEmpty) {
      return <String>{};
    }
    if (isAllSelected(selected: selected, visibleIds: ids)) {
      return <String>{};
    }
    return ids.toSet();
  }

  static Set<String> applyToggle({
    required Set<String> selected,
    required String id,
    required bool select,
  }) {
    final key = id.trim();
    if (key.isEmpty || key == 'null') {
      return Set<String>.from(selected);
    }
    final next = Set<String>.from(selected);
    if (select) {
      next.add(key);
    } else {
      next.remove(key);
    }
    return next;
  }
}
