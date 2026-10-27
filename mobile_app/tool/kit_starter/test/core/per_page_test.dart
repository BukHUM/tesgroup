import 'package:flutter_test/flutter_test.dart';

import 'package:{{PACKAGE_NAME}}/core/pagination/page_result.dart';
import 'package:{{PACKAGE_NAME}}/core/pagination/per_page.dart';

void main() {
  group('PerPage', () {
    test('allows only 20, 40, 50, 100', () {
      for (final size in [20, 40, 50, 100]) {
        expect(PerPage.resolve(size), size);
        expect(PerPage.resolve('$size'), size);
      }
    });

    test('anything else falls back to 20', () {
      for (final value in [null, 0, -1, 10, 30, 101, 1000, '', 'abc', '100.0', 20.0]) {
        expect(PerPage.resolve(value), 20, reason: 'value: $value');
      }
    });
  });

  group('PageQuery', () {
    test('reads and validates the route query', () {
      expect(PageQuery.fromQueryParameters({'page': '3', 'per_page': '40'}), const PageQuery(page: 3, perPage: 40));
      expect(PageQuery.fromQueryParameters({'page': '-2', 'per_page': '999'}), const PageQuery());
      expect(const PageQuery(page: 5, perPage: 40).withPerPage(100), const PageQuery(perPage: 100));
      expect(const PageQuery(page: 2).toQueryParameters(), {'page': '2', 'per_page': '20'});
    });
  });

  group('PageResult', () {
    Map<String, Object?> body({int page = 2, int total = 356}) => {
      'data': [
        for (var i = 0; i < 20; i++) {'id': i},
      ],
      'meta': {'current_page': page, 'per_page': 20, 'total': total, 'last_page': 18},
    };

    test('parses data/meta and computes the summary range', () {
      final result = PageResult.fromJson(body(), (item) => item['id']);
      expect(result.items, hasLength(20));
      expect(result.firstItem, 21);
      expect(result.lastItem, 40);
      expect(result.hasPrevious, isTrue);
      expect(result.hasNext, isTrue);
    });

    test('rejects responses that break the contract', () {
      expect(() => PageResult.fromJson({'data': []}, (item) => item), throwsFormatException);
      expect(() => PageResult.fromJson('oops', (item) => item), throwsFormatException);
    });
  });
}
