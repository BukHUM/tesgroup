/// Cache keys tied to the logged-in mobile user (avoid cross-account bleed).
class MobileCacheUserKey {
  MobileCacheUserKey._();

  static String fromUserinfo(dynamic userinfo) {
    if (userinfo is Map) {
      final uname = userinfo['uname']?.toString().trim() ?? '';
      if (uname.isNotEmpty) {
        return uname;
      }
      for (final key in ['id', 'user_id', 'uid']) {
        final raw = userinfo[key]?.toString().trim() ?? '';
        if (raw.isNotEmpty) {
          return 'id_$raw';
        }
      }
    }
    return '';
  }

  static int userIdFromUserinfo(dynamic userinfo) {
    if (userinfo is! Map) {
      return 0;
    }
    for (final key in ['id', 'user_id', 'uid']) {
      final id = int.tryParse(userinfo[key]?.toString() ?? '');
      if (id != null && id > 0) {
        return id;
      }
    }
    return 0;
  }
}
