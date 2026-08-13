import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
//import 'package:flutterapp/bluetooth/MainPage.dart';
//import 'package:flutterapp/hosptransection/bluetooth.controller.dart';
//import 'package:flutterapp/documents/doc011.page.dart';
import 'package:flutterapp/api/app_api_client.dart';
import 'package:flutterapp/config/api_config.dart';
import 'package:flutterapp/app_root_navigator.dart';
import 'package:flutterapp/login/login.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/app_file_logger.dart';
import 'package:flutterapp/login/login_session.dart';
import 'package:flutterapp/services/driver_location_track_service.dart';
import 'package:flutterapp/services/mobile_config_service.dart';
import 'package:flutterapp/services/mobile_outbox_sync_service.dart';
import 'package:flutterapp/utils/gps_requirement.dart';
import 'package:flutterapp/login/maintenance_session_guard.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:flutterapp/utils/services.dart';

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
      'app start (${kReleaseMode ? 'release' : 'debug'}) api=${ApiConfig.normalizedRoot()}',
    ),
  );

  runApp(const MyApp());
}

class MyApp extends StatefulWidget {
  const MyApp({super.key});

  @override
  State<MyApp> createState() => _MyAppState();
}

class _MyAppState extends State<MyApp> with WidgetsBindingObserver {
  Timer? _maintenancePollTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    MobileConfigService.instance.addListener(_onRemoteConfigChanged);
    _startMaintenancePoll();
    // Cold start after process death — restart FGS if a trip was in progress.
    unawaited(DriverLocationTrackService.instance.resumeIfStored());
  }

  @override
  void dispose() {
    _maintenancePollTimer?.cancel();
    MobileConfigService.instance.removeListener(_onRemoteConfigChanged);
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  void _startMaintenancePoll() {
    _maintenancePollTimer?.cancel();
    _maintenancePollTimer = Timer.periodic(
      const Duration(seconds: 45),
      (_) => unawaited(_pollMaintenanceWhileSignedIn()),
    );
  }

  Future<void> _pollMaintenanceWhileSignedIn() async {
    final token = await Services().getToken();
    if (token.trim().isEmpty) {
      return;
    }
    await MobileConfigService.instance.refreshPublicFromServer();
    await MaintenanceSessionGuard.enforceIfNeeded();
  }

  void _onRemoteConfigChanged() {
    unawaited(MaintenanceSessionGuard.enforceIfNeeded());
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      unawaited(MobileOutboxSyncService.instance.flushPending());
      unawaited(DriverLocationTrackService.instance.resumeIfStored());
      unawaited(_recheckSessionAfterResume());
    }
  }

  Future<void> _recheckSessionAfterResume() async {
    final token = await Services().getToken();
    if (token.trim().isEmpty) {
      return;
    }
    await MobileConfigService.instance.loadPublicCached();
    await MobileConfigService.instance.loadCached();
    unawaited(MobileConfigService.instance.refreshPublicFromServer());
    unawaited(MobileConfigService.instance.refreshFromServer());
    await MaintenanceSessionGuard.enforceIfNeeded();
    await _recheckGpsAfterResumeIfLoggedIn();
  }

  /// Avoid GPS prompts on the login screen (conflicts with post-login permission flow).
  Future<void> _recheckGpsAfterResumeIfLoggedIn() async {
    final ctx = appRootNavigatorKey.currentContext;
    if (ctx == null || !ctx.mounted) return;

    final sv = Services();
    final token = await sv.getGlobalVariable(sv.keyToken);
    if (token.trim().isEmpty) return;

    await MobileConfigService.instance.loadCached();
    final cached = await sv.getGlobalVariable(sv.keyUserProfile);
    final body = loginParseCachedAuthBody(cached);
    final userinfo = body != null ? loginUserinfoFromAuthBody(body) : null;
    if (userinfo == null || !MobileAppPolicy.shouldEnforceGps(userinfo)) {
      return;
    }
    if (!ctx.mounted) return;
    await GpsRequirement.ensureEnabled(ctx, reuseRecentOk: true);
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: appRootNavigatorKey,
      title: 'TES - WTMS',
      theme: AppTheme.light(),
      home: const Login(),
    );
  }
}


// Method


