import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/core/auth/session.dart';
import 'package:{{PACKAGE_NAME}}/navigation/nav_config.dart';
import 'package:{{PACKAGE_NAME}}/ui/shell/app_shell.dart';

/// Routes + guards (`.ai/rules/55-layout.md` → Router integration). Paths come from [AppRoutes].
/// Replace the placeholder builders with feature screens.
final appRouterProvider = Provider<GoRouter>((ref) {
  final session = ValueNotifier<bool>(ref.read(sessionProvider) != null);
  ref
    ..listen(sessionProvider, (_, user) => session.value = user != null)
    ..onDispose(session.dispose);

  return GoRouter(
    initialLocation: AppRoutes.dashboard,
    refreshListenable: session,
    redirect: (context, state) {
      final signedIn = session.value;
      final atLogin = state.matchedLocation == AppRoutes.login;
      if (!signedIn && !atLogin) return AppRoutes.login; // guests never see protected screens
      if (signedIn && atLogin) return AppRoutes.dashboard;
      return null;
    },
    routes: [
      GoRoute(path: AppRoutes.login, builder: (context, state) => const _Placeholder('login')),
      ShellRoute(
        builder: (context, state, child) => AppShell(location: state.uri.path, child: child),
        routes: [
          for (final link in NavConfig.allLinks)
            GoRoute(path: link.route, builder: (context, state) => _Placeholder(link.key)),
          GoRoute(path: AppRoutes.profile, builder: (context, state) => const _Placeholder('profile')),
          GoRoute(path: AppRoutes.password, builder: (context, state) => const _Placeholder('password')),
          GoRoute(path: AppRoutes.security, builder: (context, state) => const _Placeholder('security')),
          GoRoute(path: AppRoutes.forbidden, builder: (context, state) => const _Placeholder('403')),
        ],
      ),
    ],
  );
});

class _Placeholder extends StatelessWidget {
  const _Placeholder(this.name);
  final String name;

  @override
  Widget build(BuildContext context) => Center(child: Text(name));
}
