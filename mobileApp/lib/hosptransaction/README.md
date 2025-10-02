# Hospital Transaction Module

ระบบจัดการธุรกรรมโรงพยาบาลสำหรับ TES Group Mobile Application

## ไฟล์ในโมดูล

### 1. `hosptransection.page.dart`
หน้าหลักสำหรับการจัดการธุรกรรมโรงพยาบาล

**ฟีเจอร์:**
- เลือกประเภทขยะ
- เลือกถัง
- กรอก/สแกน QR Code
- กรอกน้ำหนักต่างๆ (ถัง, ขยะ, รวม)
- ระบุสถานที่ย้ายไปและรถถัง
- แสดงรายการธุรกรรม
- บันทึกข้อมูลธุรกรรม
- เชื่อมต่อกับ GPS

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => HospTransction(
      parameters: parameters,
      resultTransectionEMP: resultTransectionEMP,
      signatueType: 'hospital',
    ),
  ),
);
```

### 2. `hosptransection.controller.dart`
Controller สำหรับจัดการข้อมูลและ API calls

**ฟังก์ชันหลัก:**
- `getWasteTypes()` - ดึงประเภทขยะ
- `getTanks()` - ดึงรายการถัง
- `getTransactions()` - ดึงรายการธุรกรรม
- `submitTransaction()` - ส่งข้อมูลธุรกรรม
- `getTransactionById()` - ดึงธุรกรรมตาม ID
- `updateTransaction()` - อัปเดตธุรกรรม
- `deleteTransaction()` - ลบธุรกรรม
- `validateTransactionData()` - ตรวจสอบข้อมูลธุรกรรม
- `searchTransactions()` - ค้นหาธุรกรรม
- `getTransactionStatistics()` - ดึงสถิติธุรกรรม

**การใช้งาน:**
```dart
// ดึงประเภทขยะ
List<Map<String, dynamic>> wasteTypes = 
    await HospTransctionCtrl.getWasteTypes();

// ส่งธุรกรรม
Map<String, dynamic> result = await HospTransctionCtrl.submitTransaction(
  wastetypeid: '1',
  tankid: '2',
  qrcode: 'QR001',
  tankweight: '50.5',
  wasteweight: '25.0',
  tankwasteweight: '75.5',
  moveto: 'โรงงาน',
  tankcar: 'รถ001',
  location: 'ตำแหน่งปัจจุบัน',
);
```

### 3. `hosptransection.model.dart`
Models สำหรับข้อมูลธุรกรรมโรงพยาบาล

**Models:**
- `HospTransectionModel` - ข้อมูลธุรกรรมโรงพยาบาล
- `BtnPOP` - ข้อมูลปุ่ม

**การใช้งาน:**
```dart
// สร้าง model จาก JSON
HospTransectionModel transaction = HospTransectionModel.fromJson(jsonData);

// แปลงเป็น JSON
Map<String, dynamic> json = transaction.toJson();

// สร้าง list จาก JSON
List<HospTransectionModel> transactions = 
    HospTransectionModel.fromJsonList(jsonList);
```

### 4. `hosptransectionenterdata.page.dart`
หน้าสำหรับกรอกข้อมูลธุรกรรม

**ฟีเจอร์:**
- Form สำหรับกรอกข้อมูลธุรกรรม
- Validation ข้อมูล
- บันทึกข้อมูล
- ล้างข้อมูล

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => HospTransectionEnterData(
      datas: parameters,
      posGPS: currentLocation,
      btSevices: bluetoothServices,
    ),
  ),
);
```

### 5. `scanQrBin.dart`
หน้าสำหรับสแกน QR Code

**ฟีเจอร์:**
- สแกน QR Code ด้วยกล้อง
- เปิด/ปิดแฟลช
- เปลี่ยนกล้องหน้า/หลัง
- แสดงผลการสแกน
- ประมวลผล QR Code

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => ScanQrBin(
      parameters: parameters,
    ),
  ),
).then((scannedCode) {
  if (scannedCode != null) {
    // ใช้ QR Code ที่สแกนได้
    print('Scanned QR Code: $scannedCode');
  }
});
```

### 6. `bluetooth.controller.dart`
Controller สำหรับจัดการ Bluetooth

**ฟังก์ชันหลัก:**
- `isBluetoothAvailable()` - ตรวจสอบว่า Bluetooth พร้อมใช้งาน
- `isBluetoothEnabled()` - ตรวจสอบว่า Bluetooth เปิดอยู่
- `enableBluetooth()` - เปิด Bluetooth
- `getPairedDevices()` - ดึงอุปกรณ์ที่จับคู่แล้ว
- `connectToDevice()` - เชื่อมต่ออุปกรณ์
- `sendData()` - ส่งข้อมูล
- `printToBluetooth()` - พิมพ์ผ่าน Bluetooth
- `printTransactionReceipt()` - พิมพ์ใบเสร็จธุรกรรม

**การใช้งาน:**
```dart
// ตรวจสอบ Bluetooth
bool isAvailable = await BluetoothServices.isBluetoothAvailable();
bool isEnabled = await BluetoothServices.isBluetoothEnabled();

// ดึงอุปกรณ์ที่จับคู่แล้ว
List<BluetoothDevice> devices = await BluetoothServices.getPairedDevices();

// พิมพ์ใบเสร็จ
bool success = await BluetoothServices.printTransactionReceipt(
  device: selectedDevice,
  transaction: transactionData,
);
```

## API Endpoints

### GET `/api/hosptransection/waste-types`
ดึงประเภทขยะ

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "name": "ขยะติดเชื้อ",
      "description": "ขยะจากโรงพยาบาล"
    }
  ]
}
```

### GET `/api/hosptransection/tanks`
ดึงรายการถัง

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "name": "ถัง A",
      "capacity": "100",
      "type": "infectious"
    }
  ]
}
```

### GET `/api/hosptransection/transactions`
ดึงรายการธุรกรรม

**Response:**
```json
{
  "fnsuccess": true,
  "data": [
    {
      "id": "1",
      "transectionid": "TXN001",
      "qrcode": "QR001",
      "tankweight": "50.5",
      "wasteweight": "25.0",
      "tankwasteweight": "75.5"
    }
  ]
}
```

### POST `/api/hosptransection/submit`
ส่งข้อมูลธุรกรรม

**Request:**
```json
{
  "wastetypeid": "1",
  "tankid": "2",
  "qrcode": "QR001",
  "tankweight": "50.5",
  "wasteweight": "25.0",
  "tankwasteweight": "75.5",
  "moveto": "โรงงาน",
  "tankcar": "รถ001",
  "location": "ตำแหน่งปัจจุบัน",
  "submit_date": "2024-01-01T00:00:00Z"
}
```

**Response:**
```json
{
  "fnsuccess": true,
  "message": "บันทึกข้อมูลสำเร็จ",
  "data": {
    "transaction_id": "TXN001"
  }
}
```

### GET `/api/hosptransection/transaction/{id}`
ดึงธุรกรรมตาม ID

### PUT `/api/hosptransection/transaction/{id}`
อัปเดตธุรกรรม

### DELETE `/api/hosptransection/transaction/{id}`
ลบธุรกรรม

### GET `/api/hosptransection/search`
ค้นหาธุรกรรม

### GET `/api/hosptransection/statistics`
ดึงสถิติธุรกรรม

## การใช้งานในแอพ

1. **เพิ่ม import:**
```dart
import 'hosptransection/hosptransection.page.dart';
import 'hosptransection/hosptransection.controller.dart';
```

2. **เรียกใช้หน้า:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => HospTransction(
      parameters: parameters,
      resultTransectionEMP: resultTransectionEMP,
      signatueType: 'hospital',
    ),
  ),
);
```

3. **ใช้ Controller:**
```dart
// ดึงข้อมูล
List<Map<String, dynamic>> wasteTypes = 
    await HospTransctionCtrl.getWasteTypes();

// ส่งธุรกรรม
Map<String, dynamic> result = await HospTransctionCtrl.submitTransaction(
  wastetypeid: wastetypeid,
  tankid: tankid,
  qrcode: qrcode,
  tankweight: tankweight,
  wasteweight: wasteweight,
  tankwasteweight: tankwasteweight,
  moveto: moveto,
  tankcar: tankcar,
  location: location,
);
```

## การตั้งค่า

### Form Validation
```dart
Map<String, String> errors = HospTransctionCtrl.validateTransactionData(
  wastetypeid: wastetypeid,
  tankid: tankid,
  qrcode: qrcode,
  tankweight: tankweight,
  wasteweight: wasteweight,
  tankwasteweight: tankwasteweight,
);
```

### Error Handling
```dart
try {
  var result = await HospTransctionCtrl.submitTransaction(...);
  if (result['success']) {
    // สำเร็จ
  } else {
    // แสดง error
    print(result['message']);
  }
} catch (e) {
  // จัดการ error
  print('Error: $e');
}
```

### Bluetooth Setup
```dart
// ตรวจสอบ Bluetooth
bool isAvailable = await BluetoothServices.isBluetoothAvailable();
if (!isAvailable) {
  // แสดงข้อความว่า Bluetooth ไม่พร้อมใช้งาน
  return;
}

bool isEnabled = await BluetoothServices.isBluetoothEnabled();
if (!isEnabled) {
  // ขอเปิด Bluetooth
  await BluetoothServices.enableBluetooth();
}
```

## Best Practices

1. **ตรวจสอบข้อมูลก่อนส่ง** - ใช้ `validateTransactionData()`
2. **แสดง loading state** - ใช้ `CircularProgressIndicator`
3. **จัดการ error** - ใช้ `Services.showErrorToast()`
4. **ตรวจสอบ response** - ตรวจสอบ `fnsuccess` ก่อนใช้งาน
5. **ใช้ GPS** - ตรวจสอบตำแหน่งก่อนบันทึกข้อมูล
6. **จัดการ Bluetooth** - ตรวจสอบสถานะก่อนใช้งาน

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถโหลดข้อมูลได้**
   - ตรวจสอบ API endpoint
   - ตรวจสอบการเชื่อมต่ออินเทอร์เน็ต

2. **ส่งข้อมูลไม่สำเร็จ**
   - ตรวจสอบข้อมูลที่กรอก
   - ตรวจสอบ validation errors

3. **QR Code สแกนไม่ได้**
   - ตรวจสอบสิทธิ์กล้อง
   - ตรวจสอบแสงสว่าง

4. **Bluetooth ไม่ทำงาน**
   - ตรวจสอบการเปิด Bluetooth
   - ตรวจสอบการจับคู่อุปกรณ์

5. **GPS ไม่ทำงาน**
   - ตรวจสอบสิทธิ์ตำแหน่ง
   - ตรวจสอบการเปิด GPS

## License

© 2024 TES Group. All rights reserved.
