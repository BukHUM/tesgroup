# System Health Monitoring - TES Group

## 📊 ภาพรวม

ระบบตรวจสอบและติดตามประสิทธิภาพของระบบ TES Group ที่พัฒนาขึ้นเพื่อช่วยให้ทีมพัฒนาและผู้ดูแลระบบสามารถติดตามสถานะและประสิทธิภาพของระบบได้แบบ Real-time

## 🚀 คุณสมบัติหลัก

### 1. **System Health Dashboard**
- แสดงสถานะระบบแบบ Real-time
- ติดตามการใช้ Memory และ Disk Space
- ตรวจสอบสถานะ Database และ Cache
- แสดงจำนวนผู้ใช้งานที่ Active

### 2. **Performance Monitoring**
- ติดตาม Response Time ของแต่ละ Request
- วิเคราะห์ Slow Queries ใน Database
- แสดงสถิติการใช้งาน Memory
- ติดตามจำนวน Queries ที่ Execute

### 3. **Real-time Charts**
- กราฟแสดงแนวโน้มประสิทธิภาพ 24 ชั่วโมงล่าสุด
- แสดงจำนวน Requests, Response Time, และ Slow Requests
- อัปเดตข้อมูลแบบ Real-time ทุก 30 วินาที

### 4. **Database Performance Analysis**
- แสดงตารางที่มีการ Query บ่อยที่สุด
- ติดตาม Slow Queries และ Duplicate Queries
- วิเคราะห์ Query Types (SELECT, INSERT, UPDATE, DELETE)

### 5. **Error Monitoring**
- แสดง Error ล่าสุดจาก Log Files
- ติดตาม Critical และ Error Level Logs
- แสดงข้อมูล Error พร้อม Timestamp

## 🛠️ การติดตั้งและใช้งาน

### 1. **การเข้าถึง Dashboard**
```
URL: /system-health
```

### 2. **API Endpoints**
- `GET /api/system-health/data` - ข้อมูลสถานะระบบ
- `GET /api/system-health/slow-queries` - Slow Queries ล่าสุด
- `GET /api/system-health/performance-chart` - ข้อมูลสำหรับ Charts
- `GET /api/system-health/database-performance` - สถิติ Database

### 3. **Middleware ที่ใช้**
- `PerformanceLogging` - ติดตาม Response Time และ Memory Usage
- `DatabaseQueryLogging` - ติดตาม Database Queries

## 📈 การติดตามข้อมูล

### 1. **Performance Metrics**
- **Response Time**: เวลาตอบสนองของแต่ละ Request
- **Memory Usage**: การใช้ Memory ของระบบ
- **Query Count**: จำนวน Database Queries
- **Slow Queries**: Queries ที่ใช้เวลามากกว่า 100ms

### 2. **System Resources**
- **Memory**: Current, Peak, และ Limit
- **Disk Space**: Used, Free, และ Total
- **Database Connections**: จำนวน Connection ที่ Active
- **Cache Status**: สถานะการทำงานของ Cache

### 3. **User Activity**
- **Active Users**: ผู้ใช้งานที่ Active ใน 30 นาทีล่าสุด
- **API Calls**: จำนวนการเรียก API ในชั่วโมงล่าสุด
- **Concurrent Sessions**: Session ที่ทำงานพร้อมกัน

## 🔧 การตั้งค่า

### 1. **Log Channels**
ระบบใช้ Log Channels แยกตามประเภท:
- `performance` - Performance logs
- `database` - Database query logs

### 2. **Cache Configuration**
ข้อมูลจะถูก Cache ในรูปแบบ:
- `performance_metrics_YYYY-MM-DD-HH` - Metrics รายชั่วโมง
- `query_stats_YYYY-MM-DD-HH` - Database stats รายชั่วโมง
- `slow_queries_recent` - Slow queries ล่าสุด
- `recent_requests` - Requests ล่าสุด

### 3. **Thresholds**
- **Slow Request**: > 2000ms
- **High Memory**: > 50MB
- **High Query Count**: > 20 queries per request
- **Slow Query**: > 100ms

## 📊 การอ่านข้อมูล Dashboard

### 1. **System Status**
- 🟢 **Healthy**: ระบบทำงานปกติ
- 🔴 **Error**: มีปัญหาในระบบ

### 2. **Performance Metrics**
- **Avg Response Time**: เวลาเฉลี่ยในการตอบสนอง
- **Slow Queries**: จำนวน Queries ที่ช้า
- **Cache Hit Rate**: อัตราการ Hit ของ Cache
- **Active Users**: จำนวนผู้ใช้งานที่ Active

### 3. **Resource Usage**
- **Memory Usage**: แสดงเป็น Progress Bar พร้อมเปอร์เซ็นต์
- **Disk Space**: แสดงการใช้งาน Disk พร้อมเปอร์เซ็นต์

### 4. **Charts**
- **Requests**: จำนวน Requests รายชั่วโมง
- **Avg Response Time**: เวลาเฉลี่ยในการตอบสนอง
- **Slow Requests**: จำนวน Slow Requests

## 🚨 การแจ้งเตือน

ระบบจะแจ้งเตือนเมื่อ:
- Response Time > 2000ms
- Memory Usage > 50MB
- Query Count > 20 per request
- Slow Queries > 100ms

## 🔍 การแก้ไขปัญหา

### 1. **Slow Queries**
- ตรวจสอบ Slow Queries Table
- วิเคราะห์ Query ที่ใช้เวลานาน
- เพิ่ม Database Indexes

### 2. **High Memory Usage**
- ตรวจสอบ Memory Usage Chart
- วิเคราะห์ Endpoints ที่ใช้ Memory มาก
- ปรับปรุง Code ที่ใช้ Memory มาก

### 3. **High Response Time**
- ตรวจสอบ Performance Chart
- วิเคราะห์ Endpoints ที่ช้า
- ปรับปรุง Database Queries

## 📝 การบำรุงรักษา

### 1. **Log Rotation**
- Logs จะถูก Rotate อัตโนมัติทุกวัน
- เก็บ Logs เป็นเวลา 14 วัน

### 2. **Cache Cleanup**
- Cache จะหมดอายุอัตโนมัติ
- Performance metrics: 2 ชั่วโมง
- Recent data: 1 ชั่วโมง

### 3. **Database Optimization**
- ติดตาม Slow Queries
- เพิ่ม Indexes ที่จำเป็น
- ปรับปรุง Query Performance

## 🎯 การใช้งานในอนาคต

### Phase 2: Database Optimization
- เพิ่ม Database Indexes
- ปรับปรุง Slow Queries
- ตั้งค่า Connection Pooling

### Phase 3: Caching & Performance
- ติดตั้ง Redis
- เพิ่ม API Rate Limiting
- ปรับปรุง Mobile API Performance

### Phase 4: Advanced Monitoring
- ติดตั้ง APM Tools
- เพิ่ม Real-time Alerts
- สร้าง Performance Reports

## 📞 การสนับสนุน

หากมีปัญหาหรือข้อสงสัยเกี่ยวกับระบบ Monitoring สามารถติดต่อทีมพัฒนาได้ที่:
- Email: dev@tesgroup.com
- Line: @tesgroup-dev

---

**หมายเหตุ**: ระบบนี้เป็นส่วนหนึ่งของ Phase 1 ในการพัฒนาระบบ Monitoring สำหรับ TES Group ตามแผนการพัฒนาที่กำหนดไว้ใน `วิเคราะห์ประสิทธิภาพ.md`
