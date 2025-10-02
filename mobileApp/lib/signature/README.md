# Signature Module

ระบบลายเซ็นดิจิทัลสำหรับ TES Group Mobile Application

## ไฟล์ในโมดูล

### 1. `signature.page.dart`
หน้าหลักสำหรับการลงลายเซ็นดิจิทัล

**ฟีเจอร์:**
- ลงลายเซ็นด้วยปลายนิ้วหรือปากกาสไตลัส
- ลบลายเซ็นและเริ่มใหม่
- บันทึกลายเซ็นเป็นรูปภาพดิจิทัล
- แสดงตัวอย่างลายเซ็น
- ส่งข้อมูลลายเซ็นกลับไปยังหน้าจอก่อนหน้า

**การใช้งาน:**
```dart
final result = await Navigator.push<Map<String, dynamic>>(
  context,
  MaterialPageRoute(
    builder: (context) => SignaturePage(
      signatureType: 'sender', // หรือ 'receiver'
      parameters: {'orderId': '12345'},
      resultTransectionEMP: transactionData,
    ),
  ),
);

if (result != null && result['signature'] != null) {
  String signatureData = result['signature'];
  // ใช้ข้อมูลลายเซ็น
}
```

### 2. `signature.service.dart`
Service สำหรับจัดการข้อมูลลายเซ็น

**ฟังก์ชันหลัก:**
- `signatureToBase64()` - แปลงลายเซ็นเป็น Base64
- `signatureToDataUrl()` - แปลงลายเซ็นเป็น Data URL
- `base64ToBytes()` - แปลง Base64 กลับเป็น bytes
- `isValidSignature()` - ตรวจสอบความถูกต้องของลายเซ็น
- `getSignatureInfo()` - ดูข้อมูลลายเซ็น
- `createController()` - สร้าง SignatureController

**การใช้งาน:**
```dart
// แปลงลายเซ็นเป็น Base64
String? base64 = await SignatureService.signatureToBase64(controller);

// ตรวจสอบความถูกต้อง
bool isValid = SignatureService.isValidSignature(signatureData);

// ดูข้อมูลลายเซ็น
Map<String, dynamic> info = SignatureService.getSignatureInfo(signatureData);
```

### 3. `signature_example.dart`
หน้าตัวอย่างการใช้งานลายเซ็น

**ฟีเจอร์:**
- เลือกประเภทลายเซ็น (ผู้ส่ง/ผู้รับ)
- เปิดหน้าลายเซ็น
- แสดงตัวอย่างลายเซ็นที่บันทึก
- ดูข้อมูลลายเซ็น
- ลบลายเซ็น

## การติดตั้ง

### Dependencies ที่จำเป็น
```yaml
dependencies:
  signature: ^5.5.0
  flutter:
    sdk: flutter
```

### การใช้งานในแอพ

1. **เพิ่ม import:**
```dart
import 'signature/signature.page.dart';
import 'signature/signature.service.dart';
```

2. **เรียกใช้หน้าลายเซ็น:**
```dart
final result = await Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => SignaturePage(
      signatureType: 'sender',
      parameters: parameters,
      resultTransectionEMP: transactionData,
    ),
  ),
);
```

3. **จัดการข้อมูลลายเซ็น:**
```dart
if (result != null && result['signature'] != null) {
  String signatureData = result['signature'];
  
  // ตรวจสอบความถูกต้อง
  if (SignatureService.isValidSignature(signatureData)) {
    // ใช้ข้อมูลลายเซ็น
    print('ลายเซ็นถูกต้อง');
  }
}
```

## API Response Format

เมื่อบันทึกลายเซ็นสำเร็จ จะได้ข้อมูลในรูปแบบ:

```dart
{
  'signature': 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAA...',
  'signatureType': 'sender',
  'parameters': {...},
  'resultTransectionEMP': {...},
}
```

## การตั้งค่า

### SignatureController Settings
```dart
final controller = SignatureController(
  penStrokeWidth: 2,           // ความหนาของปากกา
  penColor: Colors.black,      // สีปากกา
  exportBackgroundColor: Colors.white, // สีพื้นหลัง
);
```

### Custom Settings
```dart
final controller = SignatureService.createController(
  penStrokeWidth: 3,
  penColor: Colors.blue,
  backgroundColor: Colors.grey[100],
  exportBackgroundColor: true,
);
```

## Error Handling

```dart
try {
  final result = await Navigator.push(...);
  if (result != null && result['signature'] != null) {
    // ใช้ข้อมูลลายเซ็น
  } else {
    // ผู้ใช้ยกเลิกการลงลายเซ็น
  }
} catch (e) {
  // จัดการ error
  print('Error: $e');
}
```

## Best Practices

1. **ตรวจสอบความถูกต้องของลายเซ็นก่อนใช้งาน**
2. **ใช้ try-catch ในการจัดการ error**
3. **ลบ SignatureController เมื่อไม่ใช้แล้ว**
4. **ตรวจสอบขนาดของลายเซ็นก่อนส่งไปยัง API**

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ลายเซ็นไม่แสดง**
   - ตรวจสอบว่า signature data ถูกต้อง
   - ตรวจสอบ base64 encoding

2. **ลายเซ็นไม่บันทึก**
   - ตรวจสอบ permission ของแอพ
   - ตรวจสอบ storage space

3. **Performance issues**
   - ลดขนาดของลายเซ็น
   - ใช้ compression ถ้าจำเป็น

## License

© 2024 TES Group. All rights reserved.
