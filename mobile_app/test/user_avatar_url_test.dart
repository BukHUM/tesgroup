import 'package:flutter_test/flutter_test.dart';
import 'package:flutterapp/utils/user_avatar_url.dart';

void main() {
  test('uses avatar_url with auth when present', () {
    final meta = UserAvatarUrl.fromUserinfo({
      'avatar_url': 'https://staging.example.com/api/auth/avatar-image',
      'avatar_auth': 1,
      'avatar_cache_bust': '1717500000',
    });
    expect(meta, isNotNull);
    expect(meta!.requiresAuth, isTrue);
    expect(meta.url, contains('v=1717500000'));
    expect(meta.relativeRequestPath, contains('api/auth/avatar-image'));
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
