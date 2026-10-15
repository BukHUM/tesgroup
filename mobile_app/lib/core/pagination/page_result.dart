import 'dart:math' as math;

import 'package:flutter/foundation.dart';

/// One page of an offset-paginated API list:
/// `{ "data": [...], "meta": { "current_page", "per_page", "total", "last_page" } }`.
@immutable
class PageResult<T> {
  const PageResult({
    required this.items,
    required this.currentPage,
    required this.perPage,
    required this.total,
    required this.lastPage,
  });

  /// Throws [FormatException] when the response does not match the contract.
  factory PageResult.fromJson(Object? json, T Function(Map<String, Object?> item) parseItem) {
    if (json case {
      'data': final List<Object?> data,
      'meta': {
        'current_page': final int currentPage,
        'per_page': final int perPage,
        'total': final int total,
        'last_page': final int lastPage,
      },
    }) {
      final items = data.map((item) {
        if (item is! Map<String, Object?>) throw const FormatException('List item is not an object');
        return parseItem(item);
      }).toList(growable: false);
      return PageResult(items: items, currentPage: currentPage, perPage: perPage, total: total, lastPage: lastPage);
    }
    throw const FormatException('Invalid paginated response');
  }

  const PageResult.empty({this.perPage = 20})
    : items = const <Never>[],
      currentPage = 1,
      total = 0,
      lastPage = 1;

  final List<T> items;
  final int currentPage;
  final int perPage;
  final int total;
  final int lastPage;

  bool get isEmpty => items.isEmpty;
  bool get hasPrevious => currentPage > 1;
  bool get hasNext => currentPage < lastPage;

  /// 1-based index of the first item on this page (0 when empty) — "แสดง 1–20 จาก 356 รายการ".
  int get firstItem => items.isEmpty ? 0 : (currentPage - 1) * perPage + 1;

  int get lastItem => items.isEmpty ? 0 : math.min(firstItem + items.length - 1, total);
}
