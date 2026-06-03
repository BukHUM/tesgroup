import 'package:flutter/material.dart';

/// Root [MaterialApp] navigator — used to dismiss global loading overlays safely.
final GlobalKey<NavigatorState> appRootNavigatorKey =
    GlobalKey<NavigatorState>();
