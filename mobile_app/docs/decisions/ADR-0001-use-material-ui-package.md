# ADR-0001: ใช้ `material_ui` แทน `package:flutter/material.dart`

- สถานะ: ยอมรับ · วันที่: 14 ต.ค. 2569

## บริบท
Flutter 3.47 (ส.ค. 2569) แยก Material/Cupertino ออกเป็นแพ็กเกจ `material_ui` และ `cupertino_ui` บน pub.dev
ไลบรารีเดิมใน SDK ถูกแช่แข็งและมีกำหนดประกาศ deprecated — go_router 18 ก็ขึ้นกับ `material_ui` แล้ว

## การตัดสินใจ
โค้ดใหม่ import `package:material_ui/material_ui.dart` เท่านั้น (AGENTS.md กฎข้อ 18, convention test)
localization ใช้ `GlobalMaterialLocalizations.delegates` จาก `material_ui`

## ผลที่ตามมา
- แพ็กเกจภายนอกที่ยังใช้ material เดิม: ห่อด้วย `MaterialUiCompatibilityBridge` ใน `MaterialApp.builder` ชั่วคราว (ADR ใหม่พร้อมรายชื่อแพ็กเกจ)
- อัปเดต `material_ui` ได้โดยไม่ต้องรออัปเกรด SDK แต่ต้องรัน verification เต็มทุกครั้ง
