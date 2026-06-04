import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/user_avatar_url.dart';

void main() {
  test('uses signed avatar_url without auth', () {
    final meta = UserAvatarUrl.fromUserinfo({
      'avatar_url':
          'https://staging.example.com/api/user-avatar/670411?expires=1&signature=abc',
      'avatar_auth': 0,
      'avatar_cache_bust': '1717500000',
    });
    expect(meta, isNotNull);
    expect(meta!.requiresAuth, isFalse);
    expect(meta.url, isNot(contains('&v=')));
    expect(
      UserAvatarUrl.requestUri(meta).toString(),
      'https://staging.example.com/api/user-avatar/670411?expires=1&signature=abc',
    );
  });

  test('normalizes legacy concat user_img path', () {
    final meta = UserAvatarUrl.fromUserinfo({
      'id': '42',
      'user_img': 'img42/user_avatars/42/avatar.jpg',
    });
    expect(meta, isNotNull);
    expect(meta!.requiresAuth, isTrue);
    expect(meta.apiPath, 'api/auth/avatar-image');
  });

  test('legacy storage path without user_avatars prefix', () {
    final meta = UserAvatarUrl.fromUserinfo({
      'id': '7',
      'user_img': 'photo.jpg',
    });
    expect(meta, isNotNull);
    expect(meta!.requiresAuth, isFalse);
    expect(meta.url, contains('storage/img7/photo.jpg'));
  });
}
