/// บัญชี Admin / System Admin — ทดสอบแอปโดยไม่ถูกจำกัดสายงาน / GPS / เช็คอินหน้างาน
class MobileSuperUser {
  MobileSuperUser._();

  static bool isActive(dynamic userinfo) {
    if (userinfo is! Map) {
      return false;
    }
    final v = userinfo['mobile_super_user'];
    return v == true ||
        v == 1 ||
        v?.toString() == '1' ||
        v?.toString().toLowerCase() == 'true';
  }
}
