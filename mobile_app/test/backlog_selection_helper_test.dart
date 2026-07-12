import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/hospitals/backlog_selection_helper.dart';

void main() {
  group('BacklogSelectionHelper', () {
    test('toggleSelectAll selects all then clears', () {
      const visible = ['1', '2', '3'];
      final first = BacklogSelectionHelper.toggleSelectAll(
        selected: {},
        visibleIds: visible,
      );
      expect(first, {'1', '2', '3'});

      final cleared = BacklogSelectionHelper.toggleSelectAll(
        selected: first,
        visibleIds: visible,
      );
      expect(cleared, isEmpty);
    });

    test('ignores empty and null ids', () {
      final ids = BacklogSelectionHelper.selectableIds(['1', '', 'null', ' 2 ']);
      expect(ids, ['1', '2']);
    });

    test('applyToggle adds and removes', () {
      final added = BacklogSelectionHelper.applyToggle(
        selected: {},
        id: '10',
        select: true,
      );
      expect(added, {'10'});
      final removed = BacklogSelectionHelper.applyToggle(
        selected: added,
        id: '10',
        select: false,
      );
      expect(removed, isEmpty);
    });

    test('isAllSelected requires every visible id', () {
      expect(
        BacklogSelectionHelper.isAllSelected(
          selected: {'1', '2'},
          visibleIds: ['1', '2', '3'],
        ),
        isFalse,
      );
      expect(
        BacklogSelectionHelper.isAllSelected(
          selected: {'1', '2', '3', '9'},
          visibleIds: ['1', '2', '3'],
        ),
        isTrue,
      );
    });
  });
}
