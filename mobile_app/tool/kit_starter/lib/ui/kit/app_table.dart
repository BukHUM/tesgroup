import 'dart:ui' show FontFeature;

import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/ui/icons/app_icons.dart';
import 'package:{{PACKAGE_NAME}}/ui/kit/ring_focus.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_tokens.g.dart';

/// primary: always visible · secondary: hidden < 768 px · tertiary: hidden < 1024 px.
enum ColumnPriority { primary, secondary, tertiary }

@immutable
class AppColumn<T> {
  const AppColumn({
    required this.label,
    required this.cell,
    this.priority = ColumnPriority.primary,
    this.numeric = false,
    this.sortKey,
    this.flex = 1,
  });

  final String label;
  final Widget Function(T row) cell;
  final ColumnPriority priority;

  /// End-aligned with tabular figures.
  final bool numeric;

  /// Whitelisted sort key sent to the API (`sort=created_at`); null = not sortable.
  final String? sortKey;
  final int flex;

  bool visibleAt(double width) => switch (priority) {
    ColumnPriority.primary => true,
    ColumnPriority.secondary => width >= AppBreakpoints.md,
    ColumnPriority.tertiary => width >= AppBreakpoints.lg,
  };
}

@immutable
class AppSort {
  const AppSort(this.key, {this.descending = false});
  final String key;
  final bool descending;
}

@immutable
class AppRowAction<T> {
  const AppRowAction({required this.label, required this.onSelected, this.isDestructive = false});
  final String label;
  final void Function(T row) onSelected;
  final bool isDestructive;
}

/// Responsive data table (`.ai/rules/50-ui-ux.md` → Tables). Needs bounded height (put it in
/// `Expanded`): the header stays visible while rows scroll. Below 640 px it becomes a lite card
/// list; tapping a card opens a sheet with every field.
class AppTable<T> extends StatelessWidget {
  const AppTable({
    super.key,
    required this.rows,
    required this.columns,
    required this.emptyState,
    this.onRowTap,
    this.actions = const [],
    this.sort,
    this.onSort,
    this.rowKey,
    this.openLabel,
  });

  final List<T> rows;
  final List<AppColumn<T>> columns;
  final Widget emptyState;
  final void Function(T row)? onRowTap;
  final List<AppRowAction<T>> actions;
  final AppSort? sort;
  final ValueChanged<AppSort>? onSort;
  final Key Function(T row)? rowKey;

  /// Label of the button in the phone detail sheet that calls [onRowTap] (e.g. "ดูรายละเอียด").
  final String? openLabel;

  @override
  Widget build(BuildContext context) {
    if (rows.isEmpty) return emptyState;
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        if (width < AppBreakpoints.sm) return _LiteList<T>(table: this);
        final visible = columns.where((column) => column.visibleAt(width)).toList();
        return DecoratedBox(
          decoration: BoxDecoration(
            color: AppColors.white,
            border: Border.all(color: AppColors.ink200),
            borderRadius: BorderRadius.circular(AppRadius.md),
          ),
          child: Column(
            children: [
              _HeaderRow<T>(table: this, columns: visible),
              const Divider(),
              Expanded(
                child: ListView.separated(
                  itemCount: rows.length,
                  separatorBuilder: (_, _) => const Divider(),
                  itemBuilder: (context, index) => _DataRow<T>(table: this, columns: visible, row: rows[index]),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _HeaderRow<T> extends StatelessWidget {
  const _HeaderRow({required this.table, required this.columns});

  final AppTable<T> table;
  final List<AppColumn<T>> columns;

  @override
  Widget build(BuildContext context) {
    final style = Theme.of(context).textTheme.labelMedium?.copyWith(color: AppColors.ink600);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: AppSpace.s4, vertical: AppSpace.s3),
      child: Row(
        children: [
          for (final column in columns)
            Expanded(
              flex: column.flex,
              child: Align(
                alignment: column.numeric ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
                child: _headerCell(column, style),
              ),
            ),
          if (table.actions.isNotEmpty) const SizedBox(width: AppLayout.touchTarget),
        ],
      ),
    );
  }

  Widget _headerCell(AppColumn<T> column, TextStyle? style) {
    final sortKey = column.sortKey;
    final onSort = table.onSort;
    if (sortKey == null || onSort == null) return Text(column.label, style: style);
    final active = table.sort?.key == sortKey;
    final descending = active && (table.sort?.descending ?? false);
    return RingFocus(
      keyboardOnly: true,
      child: Semantics(
        button: true,
        child: InkWell(
          onTap: () => onSort(AppSort(sortKey, descending: active && !descending)),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(column.label, style: style),
              if (active)
                Icon(
                  descending ? AppIcons.sortDescending : AppIcons.sortAscending,
                  size: AppIcons.sizeSmall,
                  color: AppColors.ink600,
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DataRow<T> extends StatelessWidget {
  const _DataRow({required this.table, required this.columns, required this.row});

  final AppTable<T> table;
  final List<AppColumn<T>> columns;
  final T row;

  @override
  Widget build(BuildContext context) {
    final onTap = table.onRowTap;
    return InkWell(
      key: table.rowKey?.call(row),
      onTap: onTap == null ? null : () => onTap(row),
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: AppLayout.touchTarget),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: AppSpace.s4, vertical: AppSpace.s2),
          child: Row(
            children: [
              for (final column in columns)
                Expanded(flex: column.flex, child: _Cell<T>(column: column, row: row)),
              if (table.actions.isNotEmpty) _RowMenu<T>(actions: table.actions, row: row),
            ],
          ),
        ),
      ),
    );
  }
}

class _Cell<T> extends StatelessWidget {
  const _Cell({required this.column, required this.row});

  final AppColumn<T> column;
  final T row;

  @override
  Widget build(BuildContext context) {
    final child = column.cell(row);
    if (!column.numeric) return Align(alignment: AlignmentDirectional.centerStart, child: child);
    return Align(
      alignment: AlignmentDirectional.centerEnd,
      child: DefaultTextStyle.merge(
        style: const TextStyle(fontFeatures: [FontFeature.tabularFigures()]),
        textAlign: TextAlign.end,
        child: child,
      ),
    );
  }
}

class _RowMenu<T> extends StatelessWidget {
  const _RowMenu({required this.actions, required this.row});

  final List<AppRowAction<T>> actions;
  final T row;

  @override
  Widget build(BuildContext context) {
    return MenuAnchor(
      menuChildren: [
        for (final action in actions)
          MenuItemButton(
            onPressed: () => action.onSelected(row),
            child: Text(
              action.label,
              style: action.isDestructive ? const TextStyle(color: AppColors.danger700) : null,
            ),
          ),
      ],
      builder: (context, controller, _) => RingFocus(
        keyboardOnly: true,
        child: IconButton(
          tooltip: MaterialLocalizations.of(context).showMenuTooltip,
          icon: const Icon(AppIcons.more, size: AppIcons.size),
          onPressed: () => controller.isOpen ? controller.close() : controller.open(),
        ),
      ),
    );
  }
}

/// < 640 px: compact cards with primary fields; tap opens a sheet with all fields.
class _LiteList<T> extends StatelessWidget {
  const _LiteList({required this.table});

  final AppTable<T> table;

  @override
  Widget build(BuildContext context) {
    final primary = table.columns.where((column) => column.priority == ColumnPriority.primary).toList();
    return ListView.separated(
      itemCount: table.rows.length,
      separatorBuilder: (_, _) => const SizedBox(height: AppSpace.s2),
      itemBuilder: (context, index) {
        final row = table.rows[index];
        return Card(
          key: table.rowKey?.call(row),
          child: InkWell(
            borderRadius: BorderRadius.circular(AppRadius.md),
            onTap: () => _showDetail(context, row),
            child: Padding(
              padding: const EdgeInsets.all(AppSpace.s3),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [for (final column in primary) _LabeledValue<T>(column: column, row: row)],
                    ),
                  ),
                  if (table.actions.isNotEmpty) _RowMenu<T>(actions: table.actions, row: row),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  Future<void> _showDetail(BuildContext context, T row) => showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (context) => SafeArea(
      child: ListView(
        shrinkWrap: true,
        padding: const EdgeInsets.fromLTRB(AppSpace.s4, 0, AppSpace.s4, AppSpace.s6),
        children: [
          for (final column in table.columns) _LabeledValue<T>(column: column, row: row),
          if (table.onRowTap != null && table.openLabel != null) ...[
            const SizedBox(height: AppSpace.s3),
            Align(
              alignment: AlignmentDirectional.centerStart,
              child: OutlinedButton(
                onPressed: () {
                  Navigator.of(context).pop();
                  table.onRowTap!(row);
                },
                child: Text(table.openLabel!),
              ),
            ),
          ],
        ],
      ),
    ),
  );
}

class _LabeledValue<T> extends StatelessWidget {
  const _LabeledValue({required this.column, required this.row});

  final AppColumn<T> column;
  final T row;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: AppSpace.s1),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 112,
            child: Text(
              column.label,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.ink600),
            ),
          ),
          Expanded(child: _Cell<T>(column: column, row: row)),
        ],
      ),
    );
  }
}
