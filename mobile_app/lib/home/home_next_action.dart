import 'package:flutterapp/cache/home_stats_cache.dart';

/// การ์ด "งานถัดไป" บนหน้าแรก — แบบที่จะแสดง
enum HomeNextActionKind {
  /// ยังไม่สแกนเข้างาน (ล็อกเมนูอื่น)
  checkIn,

  /// มีงานค้างจากวันก่อน
  backlog,

  /// มีเที่ยวส่งต่อที่ยังไม่ปิด
  transferShipment,

  /// ยังมีงานเก็บขนวันนี้
  collectionProgress,

  /// งานวันนี้ครบแล้ว → ปิดงาน
  endOfDay,

  /// วันนี้ไม่มีงานเก็บขน
  noWork,
}

/// เมนูที่ผู้ใช้เปิดได้ (ตาม Home ตามบทบาท) — แยกออกมาเพื่อทดสอบได้โดยไม่ต้องโหลด config
class HomeNextActionMenus {
  const HomeNextActionMenus({
    required this.checkIn,
    required this.collection,
    required this.transferHaul,
    required this.endOfDay,
  });

  final bool checkIn;
  final bool collection;
  final bool transferHaul;
  final bool endOfDay;
}

/// เลือกการ์ดตามลำดับความสำคัญ (docs/mockups/home-next-action/index.html)
/// คืน null เมื่อไม่มีการ์ดที่เหมาะกับผู้ใช้คนนี้ (เช่น ไม่มีเมนูที่เกี่ยวข้อง)
/// หรือยังไม่มีข้อมูลสถิติ ([stats] = null — ผู้เรียกแสดง skeleton/error เอง)
HomeNextActionKind? resolveHomeNextAction({
  required bool needsCheckIn,
  required HomeNextActionMenus menus,
  required HomeCollectionStatsSnapshot? stats,
}) {
  if (needsCheckIn && menus.checkIn) {
    return HomeNextActionKind.checkIn;
  }
  if (stats == null) {
    return null;
  }
  if (menus.collection && stats.pendingBacklog > 0) {
    return HomeNextActionKind.backlog;
  }
  if (menus.transferHaul && stats.activeShipment != null) {
    return HomeNextActionKind.transferShipment;
  }
  if (menus.collection && stats.inProgress + stats.remaining > 0) {
    return HomeNextActionKind.collectionProgress;
  }
  if (menus.endOfDay &&
      stats.total > 0 &&
      stats.inProgress + stats.remaining == 0) {
    return HomeNextActionKind.endOfDay;
  }
  if (menus.collection) {
    return HomeNextActionKind.noWork;
  }
  return null;
}
