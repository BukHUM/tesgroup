#!/bin/bash

echo "========================================"
echo "    TES Group Mobile Application"
echo "========================================"
echo

echo "กำลังตรวจสอบ Flutter..."
flutter doctor

echo
echo "กำลังติดตั้ง dependencies..."
flutter pub get

echo
echo "กำลังรันแอพ..."
flutter run
