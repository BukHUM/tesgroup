@echo off
echo ========================================
echo    TES Group Mobile - Test App
echo ========================================
echo.

echo กำลังตรวจสอบ Flutter...
flutter doctor

echo.
echo กำลังติดตั้ง dependencies...
flutter pub get

echo.
echo กำลังตรวจสอบ linting...
flutter analyze

echo.
echo กำลังรัน tests...
flutter test

echo.
echo กำลัง build APK สำหรับทดสอบ...
flutter build apk --debug

echo.
echo เสร็จสิ้น! ไฟล์ APK อยู่ใน: build/app/outputs/flutter-apk/app-debug.apk

pause
