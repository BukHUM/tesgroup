import 'package:dio/dio.dart';

/// Every failure of an API call, as a sealed type (`.ai/rules/40-networking.md`).
/// UI switches on the type — never on raw status codes.
sealed class ApiError implements Exception {
  const ApiError(this.message);

  /// Message from the server (`{"message": ...}`) when present; UI falls back to ARB text.
  final String? message;

  static ApiError fromDio(DioException error) {
    return switch (error.type) {
      DioExceptionType.cancel => const RequestCancelled(),
      DioExceptionType.connectionTimeout || DioExceptionType.sendTimeout || DioExceptionType.receiveTimeout =>
        const NetworkFailure(timedOut: true),
      DioExceptionType.badResponse => _fromResponse(error.response),
      _ => const NetworkFailure(timedOut: false),
    };
  }

  static ApiError _fromResponse(Response<Object?>? response) {
    final status = response?.statusCode ?? 0;
    final body = response?.data;
    final message = body is Map<String, Object?> && body['message'] is String ? body['message']! as String : null;
    return switch (status) {
      401 => Unauthenticated(message),
      403 => Forbidden(message),
      404 => NotFound(message),
      409 => Conflict(message),
      422 => ValidationFailed(message, _fieldErrors(body)),
      429 => RateLimited(message, retryAfter: _retryAfter(response)),
      >= 500 => ServerFailure(message, statusCode: status),
      _ => UnexpectedResponse(message, statusCode: status),
    };
  }

  /// `{"errors": {"email": ["..."]}}` → `{"email": ["..."]}`; anything malformed is skipped.
  static Map<String, List<String>> _fieldErrors(Object? body) {
    if (body is! Map<String, Object?>) return const {};
    final errors = body['errors'];
    if (errors is! Map<String, Object?>) return const {};
    return {
      for (final entry in errors.entries)
        if (entry.value is List<Object?>) entry.key: (entry.value! as List<Object?>).whereType<String>().toList(),
    };
  }

  static Duration? _retryAfter(Response<Object?>? response) {
    final seconds = int.tryParse(response?.headers.value('retry-after') ?? '');
    return seconds == null ? null : Duration(seconds: seconds);
  }
}

final class ValidationFailed extends ApiError {
  const ValidationFailed(super.message, this.fieldErrors);
  final Map<String, List<String>> fieldErrors;

  /// First error for a field, for `AppTextField(errorText: ...)`.
  String? first(String field) {
    final errors = fieldErrors[field];
    return errors == null || errors.isEmpty ? null : errors.first;
  }
}

final class Unauthenticated extends ApiError {
  const Unauthenticated(super.message);
}

final class Forbidden extends ApiError {
  const Forbidden(super.message);
}

final class NotFound extends ApiError {
  const NotFound(super.message);
}

final class Conflict extends ApiError {
  const Conflict(super.message);
}

final class RateLimited extends ApiError {
  const RateLimited(super.message, {this.retryAfter});
  final Duration? retryAfter;
}

final class ServerFailure extends ApiError {
  const ServerFailure(super.message, {required this.statusCode});
  final int statusCode;
}

final class UnexpectedResponse extends ApiError {
  const UnexpectedResponse(super.message, {required this.statusCode});
  final int statusCode;
}

final class NetworkFailure extends ApiError {
  const NetworkFailure({required this.timedOut}) : super(null);
  final bool timedOut;
}

final class RequestCancelled extends ApiError {
  const RequestCancelled() : super(null);
}
