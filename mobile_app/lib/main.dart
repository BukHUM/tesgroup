import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
//import 'package:flutterapp/bluetooth/MainPage.dart';
//import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
//import 'package:flutterapp/documents/doc011.page.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_file_logger.dart';

/// Releases [AppApiClient] sockets when the engine is torn down.
class _AppApiLifecycleObserver extends WidgetsBindingObserver {
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.detached) {
      AppApiClient.instance.dispose();
    }
  }
}

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  WidgetsBinding.instance.addObserver(_AppApiLifecycleObserver());
  ApiConfig.validateForCurrentBuild();

  FlutterError.onError = (FlutterErrorDetails details) {
    FlutterError.presentError(details);
    unawaited(
      AppFileLogger.instance.log(
        '${details.exceptionAsString()}\n${details.stack}',
        level: 'E',
      ),
    );
  };

  PlatformDispatcher.instance.onError = (Object error, StackTrace stack) {
    unawaited(AppFileLogger.instance.log('$error\n$stack', level: 'E'));
    return true;
  };

  unawaited(
    AppFileLogger.instance.log(
      'app start (${kReleaseMode ? 'release' : 'debug'})',
    ),
  );

  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'WTMS',
      theme: AppTheme.light(),
      home: const Login(),
    );
  }
}


// Method


