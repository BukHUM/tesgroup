import 'package:flutter/widgets.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

/// The ONLY file that imports the icon package (one icon set, `.ai/rules/50-ui-ux.md`).
/// Use semantic names in widgets; sizes 16 (dense) or 20 (default).
abstract final class AppIcons {
  static const double sizeSmall = 16;
  static const double size = 20;

  // Shell
  static const IconData menu = LucideIcons.menu;
  static const IconData chevronDown = LucideIcons.chevronDown;
  static const IconData chevronLeft = LucideIcons.chevronLeft;
  static const IconData chevronRight = LucideIcons.chevronRight;
  static const IconData close = LucideIcons.x;
  static const IconData more = LucideIcons.ellipsisVertical;
  static const IconData search = LucideIcons.search;

  // Navigation (each top-level link and group needs a distinct icon)
  static const IconData dashboard = LucideIcons.layoutDashboard;
  static const IconData sales = LucideIcons.shoppingCart;
  static const IconData orders = LucideIcons.receipt;
  static const IconData customers = LucideIcons.users;
  static const IconData reports = LucideIcons.chartColumn;
  static const IconData settings = LucideIcons.settings;
  static const IconData users = LucideIcons.users;

  // Account
  static const IconData user = LucideIcons.user;
  static const IconData password = LucideIcons.keyRound;
  static const IconData security = LucideIcons.shieldCheck;
  static const IconData logout = LucideIcons.logOut;

  // Content
  static const IconData sortAscending = LucideIcons.arrowUp;
  static const IconData sortDescending = LucideIcons.arrowDown;
  static const IconData externalLink = LucideIcons.externalLink;
  static const IconData copy = LucideIcons.copy;
  static const IconData check = LucideIcons.check;
  static const IconData info = LucideIcons.info;
  static const IconData error = LucideIcons.circleAlert;
  static const IconData empty = LucideIcons.fileText;
}
