import 'dart:async';
import 'dart:io';

import 'package:http/http.dart' as http;

/// Retry policy for idempotent mobile HTTP calls.
class MobileApiRetry {
  MobileApiRetry._();

  static const int defaultMaxAttempts = 3;

  static const Set<int> retryableHttpStatuses = {408, 429, 502, 503, 504};

  static bool isRetryable(Object error, {int? statusCode}) {
    if (isTransportFailure(error)) {
      return true;
    }
    if (statusCode != null && retryableHttpStatuses.contains(statusCode)) {
      return true;
    }
    return false;
  }

  /// DNS / offline / timeout — expected in the field; log as info, not warning.
  static bool isTransportFailure(Object error) {
    if (error is TimeoutException || error is SocketException) {
      return true;
    }
    if (error is http.ClientException) {
      return true;
    }
    final text = error.toString().toLowerCase();
    return text.contains('failed host lookup') ||
        text.contains('socketexception') ||
        text.contains('network is unreachable') ||
        text.contains('connection refused') ||
        text.contains('connection reset') ||
        text.contains('timed out');
  }

  /// Runs [action] up to [maxAttempts] times when failures look transient.
  static Future<T> run<T>(
    Future<T> Function() action, {
    required bool enabled,
    int maxAttempts = defaultMaxAttempts,
    bool Function(Object error, int? statusCode)? shouldRetry,
  }) async {
    if (!enabled || maxAttempts < 2) {
      return action();
    }

    Object? lastError;
    for (var attempt = 1; attempt <= maxAttempts; attempt++) {
      try {
        return await action();
      } catch (e) {
        lastError = e;
        final retry = shouldRetry?.call(e, null) ?? isRetryable(e);
        if (!retry || attempt >= maxAttempts) {
          rethrow;
        }
        await Future<void>.delayed(_backoff(attempt));
      }
    }
    throw lastError ?? StateError('retry exhausted');
  }

  static Duration _backoff(int attempt) {
    switch (attempt) {
      case 1:
        return const Duration(milliseconds: 400);
      case 2:
        return const Duration(milliseconds: 1200);
      default:
        return const Duration(milliseconds: 2500);
    }
  }
}
