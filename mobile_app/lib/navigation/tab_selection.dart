/// Whitelists the `?tab=` query value of settings-type screens (`.ai/rules/50-ui-ux.md`).
abstract final class TabSelection {
  /// Returns [requested] when allowed, otherwise the first tab.
  static String resolve(String? requested, List<String> allowed) {
    if (allowed.isEmpty) throw ArgumentError.value(allowed, 'allowed', 'must not be empty');
    return requested != null && allowed.contains(requested) ? requested : allowed.first;
  }
}
