import 'package:flutter/foundation.dart';

/// An official page linked from a hint (`.ai/rules/50-ui-ux.md` → Hints). https only.
@immutable
class ExternalLink {
  ExternalLink({required this.label, required String url}) : uri = Uri.parse(url) {
    if (uri.scheme != 'https' || uri.host.isEmpty) {
      throw ArgumentError.value(url, 'url', 'External links must be https');
    }
  }

  final String label;
  final Uri uri;

  /// Shown next to the label so users see where they are going.
  String get host => uri.host;
}

/// Every official URL used in hints, defined once (DRY). Add providers here, not in widgets.
abstract final class ExternalLinks {
  static final ExternalLink googleCloudCredentials = ExternalLink(
    label: 'Google Cloud Console → Credentials',
    url: 'https://console.cloud.google.com/apis/credentials',
  );

  static final ExternalLink lineDevelopersConsole = ExternalLink(
    label: 'LINE Developers Console',
    url: 'https://developers.line.biz/console/',
  );
}
