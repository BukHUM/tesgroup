import 'package:flutter/foundation.dart';

/// Page sizes (AGENTS.md rule 12): default 20, options 20 / 40 / 50 / 100, whitelist-validated.
abstract final class PerPage {
  static const int defaultSize = 20;
  static const List<int> options = [20, 40, 50, 100];

  /// Any input (query string, preference, int) → an allowed size; anything else → 20.
  static int resolve(Object? value) {
    final parsed = switch (value) {
      final int number => number,
      final String text => int.tryParse(text.trim()),
      _ => null,
    };
    return parsed != null && options.contains(parsed) ? parsed : defaultSize;
  }
}

/// Page + size as carried in the route query (`?page=2&per_page=40`) and sent to the API.
@immutable
class PageQuery {
  const PageQuery({this.page = 1, this.perPage = PerPage.defaultSize});

  factory PageQuery.fromQueryParameters(Map<String, String> query) {
    final page = int.tryParse(query['page'] ?? '');
    return PageQuery(page: page != null && page >= 1 ? page : 1, perPage: PerPage.resolve(query['per_page']));
  }

  final int page;
  final int perPage;

  /// Changing the page size returns to page 1.
  PageQuery withPerPage(Object? value) => PageQuery(perPage: PerPage.resolve(value));

  PageQuery withPage(int value) => PageQuery(page: value < 1 ? 1 : value, perPage: perPage);

  Map<String, String> toQueryParameters() => {'page': '$page', 'per_page': '$perPage'};

  @override
  bool operator ==(Object other) => other is PageQuery && other.page == page && other.perPage == perPage;

  @override
  int get hashCode => Object.hash(page, perPage);
}
