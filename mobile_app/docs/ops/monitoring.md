# Monitoring

- Crash / ANR / performance: เครื่องมือเดียวที่เลือกผ่าน ADR, เชื่อมผ่าน `AppLog.reportError` ใน `bootstrap.dart`
- แจ้งเตือนเมื่อ: crash-free sessions < 99.5 %, ANR เพิ่มขึ้น, cold start เกินงบ, 401/403 พุ่ง
- ห้ามส่ง token, รหัสผ่าน, ข้อมูลส่วนบุคคล ไปยังเครื่องมือใด ๆ
- Log ความปลอดภัย (`AppLog.security`): login, logout, session หมดอายุ, 403 — ส่งเฉพาะ public id ของผู้ใช้
