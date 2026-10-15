import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'package:{{PACKAGE_NAME}}/l10n/app_localizations.dart';
import 'package:{{PACKAGE_NAME}}/navigation/app_router.dart';
import 'package:{{PACKAGE_NAME}}/ui/theme/app_theme.dart';

class App extends ConsumerWidget {
  const App({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return MaterialApp.router(
      onGenerateTitle: (context) => AppLocalizations.of(context).appTitle,
      theme: buildAppTheme(),
      locale: const Locale('th'),
      supportedLocales: AppLocalizations.supportedLocales,
      // material_ui: GlobalMaterialLocalizations.delegates includes the Cupertino + Widgets delegates.
      localizationsDelegates: const [AppLocalizations.delegate, ...GlobalMaterialLocalizations.delegates],
      routerConfig: ref.watch(appRouterProvider),
      debugShowCheckedModeBanner: false,
    );
  }
}
