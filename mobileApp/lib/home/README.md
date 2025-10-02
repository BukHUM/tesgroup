# Home Module

หน้าหลักของแอพ TES Group Mobile Application

## ไฟล์ในโมดูล

### 1. `home.dart`
หน้าหลักสำหรับแสดงรายการงาน

**ฟีเจอร์:**
- แสดงรายการงานทั้งหมด
- รีเฟรชข้อมูล
- ออกจากระบบ
- แสดงสถานะการโหลด
- แสดงข้อผิดพลาด
- แสดงสถานะว่าง

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => Home(),
  ),
);
```

### 2. `home1.dart`
หน้าหลักแบบใหม่ที่มีเมนูครบถ้วน

**ฟีเจอร์:**
- แสดงข้อมูลผู้ใช้
- เมนูหลัก 6 หมวด
- สถิติข้อมูล
- ออกจากระบบ
- Navigation ไปยังหน้าต่างๆ

**เมนูหลัก:**
- **รายการงาน** - ดูรายการงานทั้งหมด
- **โรงพยาบาล** - จัดการข้อมูลโรงพยาบาล
- **ธุรกรรมโรงพยาบาล** - จัดการธุรกรรมโรงพยาบาล
- **โหมดแมนนวล** - กรอกข้อมูลด้วยตนเอง
- **ขอเปลี่ยน POS** - ขอเปลี่ยนจุดขาย
- **ลายเซ็น** - สร้างลายเซ็นดิจิทัล

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => MyHome(),
  ),
);
```

### 3. `testshare.dart`
หน้าทดสอบการแชร์ไฟล์

**ฟีเจอร์:**
- แสดงรูปภาพตัวอย่าง
- แชร์รูปภาพ
- แชร์ข้อความ
- แชร์ไฟล์
- แชร์หลายไฟล์
- แสดงข้อผิดพลาด
- Loading state

**การใช้งาน:**
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => TestShare(),
  ),
);
```

## ฟีเจอร์หลัก

### 1. หน้าหลัก (home1.dart)

#### User Info Section
- แสดงชื่อผู้ใช้
- แสดงบทบาทผู้ใช้
- ปุ่มออกจากระบบ

#### Quick Actions
- เมนูหลัก 6 หมวด
- การ์ดสวยงามพร้อม gradient
- Navigation ไปยังหน้าต่างๆ

#### Statistics
- สถิติงานทั้งหมด
- สถิติโรงพยาบาล
- สถิติงานเสร็จสิ้น

### 2. รายการงาน (home.dart)

#### Transaction List
- แสดงรายการงานทั้งหมด
- รีเฟรชข้อมูล
- แสดงสถานะการโหลด
- แสดงข้อผิดพลาด

#### Transaction Card
- ชื่อโรงพยาบาล
- วันที่
- หมายเลข
- โรงงาน
- ปุ่ม Enter

### 3. ทดสอบการแชร์ (testshare.dart)

#### Image Preview
- แสดงรูปภาพตัวอย่าง
- Loading indicator
- Error handling

#### Share Options
- แชร์รูปภาพ
- แชร์ข้อความ
- แชร์ไฟล์
- แชร์หลายไฟล์

## การใช้งานในแอพ

### 1. ใช้หน้าหลักแบบใหม่
```dart
// ใน main.dart หรือ login.dart
Navigator.pushReplacement(
  context,
  MaterialPageRoute(
    builder: (context) => MyHome(),
  ),
);
```

### 2. ใช้หน้าหลักแบบเก่า
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => Home(),
  ),
);
```

### 3. ใช้หน้าทดสอบการแชร์
```dart
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (context) => TestShare(),
  ),
);
```

## การตั้งค่า

### 1. User Data Loading
```dart
Future<void> _loadUserData() async {
  try {
    var userName = await LocalDataServices.getString('user_name');
    var userRole = await LocalDataServices.getString('user_role');
    
    setState(() {
      _userName = userName;
      _userRole = userRole;
      _isLoading = false;
    });
  } catch (e) {
    setState(() {
      _isLoading = false;
    });
  }
}
```

### 2. Navigation
```dart
void _navigateToPage(Widget page) {
  Navigator.push(
    context,
    MaterialPageRoute(builder: (context) => page),
  );
}
```

### 3. Logout
```dart
void _logout() {
  showDialog(
    context: context,
    builder: (context) => AlertDialog(
      title: Text('ออกจากระบบ'),
      content: Text('คุณต้องการออกจากระบบหรือไม่?'),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text('ยกเลิก'),
        ),
        ElevatedButton(
          onPressed: () async {
            await LocalDataServices.clear();
            Navigator.pushAndRemoveUntil(
              context,
              MaterialPageRoute(builder: (context) => Login()),
              (route) => false,
            );
          },
          child: Text('ออกจากระบบ'),
        ),
      ],
    ),
  );
}
```

## API Integration

### 1. Transaction Data
```dart
Future<void> fetchPostView() async {
  setState(() {
    isLoading = true;
    errorMessage = '';
  });

  try {
    var param = {
      "where": "5", 
      "txt": "2020/05/04", 
      "uname": "123"
    };
    
    var response = await Services.postData(param, endpoint: '/transactions');
    
    if (Services.isSuccess(response)) {
      var responseData = Services.parseResponse(response);
      
      if (responseData['fnsuccess'] == true) {
        List<dynamic> data = responseData['data'] ?? [];
        List<TransactionModel> _transactions = TransactionModel.fromJsonList(data);
        
        setState(() {
          transactions = _transactions;
          isLoading = false;
        });
      } else {
        setState(() {
          errorMessage = responseData['message'] ?? 'เกิดข้อผิดพลาดในการโหลดข้อมูล';
          isLoading = false;
        });
      }
    } else {
      setState(() {
        errorMessage = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้';
        isLoading = false;
      });
    }
  } catch (e) {
    setState(() {
      errorMessage = Services.handleError(e);
      isLoading = false;
    });
  }
}
```

### 2. Share Functionality
```dart
Future<void> _shareImage() async {
  setState(() {
    _isLoading = true;
    _errorMessage = null;
  });

  try {
    var request = await HttpClient().getUrl(Uri.parse(fileURL));
    var response = await request.close();
    Uint8List bytes = await consolidateHttpClientResponseBytes(response);
    
    await Share.shareXFiles(
      [XFile.fromData(bytes, name: 'doc011.jpg', mimeType: 'image/jpg')],
      text: 'เอกสารจาก TES Group - doc 01/1',
    );
    
    Services.showSuccessToast('แชร์รูปภาพสำเร็จ');
  } catch (e) {
    setState(() {
      _errorMessage = 'เกิดข้อผิดพลาดในการแชร์รูปภาพ: ${e.toString()}';
    });
    Services.showErrorToast('ไม่สามารถแชร์รูปภาพได้');
  } finally {
    setState(() {
      _isLoading = false;
    });
  }
}
```

## Best Practices

1. **State Management** - ใช้ setState() อย่างเหมาะสม
2. **Error Handling** - จัดการ error อย่างครบถ้วน
3. **Loading States** - แสดง loading indicator
4. **User Feedback** - แสดง toast messages
5. **Navigation** - ใช้ MaterialPageRoute
6. **Data Persistence** - ใช้ LocalDataServices
7. **API Calls** - ใช้ Services class
8. **UI/UX** - ใช้ Material Design 3

## Troubleshooting

### ปัญหาที่พบบ่อย

1. **ไม่สามารถโหลดข้อมูลผู้ใช้ได้**
   - ตรวจสอบ LocalDataServices
   - ตรวจสอบ key names

2. **Navigation ไม่ทำงาน**
   - ตรวจสอบ import statements
   - ตรวจสอบ class names

3. **การแชร์ไม่ทำงาน**
   - ตรวจสอบ URL
   - ตรวจสอบ network connection
   - ตรวจสอบ permissions

4. **UI ไม่แสดงผล**
   - ตรวจสอบ setState()
   - ตรวจสอบ widget tree

5. **API ไม่ทำงาน**
   - ตรวจสอบ endpoint
   - ตรวจสอบ parameters
   - ตรวจสอบ response format

## License

© 2024 TES Group. All rights reserved.
