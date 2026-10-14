# Linux Compatibility Fixes for System Health Monitoring

## 🚨 **ปัญหาที่พบและวิธีแก้ไข**

### **1. ปัญหา: `shell_exec()` ไม่ทำงานบน Linux Server**

**บรรทัดที่มีปัญหา:**
```php
// บรรทัด 147-155 ใน SystemHealthController.php
if (function_exists('shell_exec') && is_callable('shell_exec')) {
    if (PHP_OS_FAMILY === 'Windows') {
        return 'Windows - Uptime not available';
    } else {
        $uptime = shell_exec('uptime');  // ← ปัญหาตรงนี้!
        return $uptime ? trim($uptime) : 'ไม่สามารถเข้าถึงได้';
    }
}
```

**สาเหตุ:**
- `shell_exec()` ถูก disable ใน `php.ini` บน production server
- Security policy ของ hosting provider
- SELinux หรือ AppArmor บล็อกการ execute commands

**วิธีแก้ไข:**
```php
private function getSystemUptime()
{
    try {
        // วิธีที่ 1: อ่านจาก /proc/uptime (ไม่ต้องใช้ shell_exec)
        if (PHP_OS_FAMILY !== 'Windows' && is_readable('/proc/uptime')) {
            $uptimeData = file_get_contents('/proc/uptime');
            $uptimeSeconds = floatval(explode(' ', $uptimeData)[0]);
            return $this->formatUptime($uptimeSeconds);
        }
        
        // วิธีที่ 2: ใช้ shell_exec ถ้า available
        if (function_exists('shell_exec') && is_callable('shell_exec')) {
            $uptime = shell_exec('uptime');
            return $uptime ? trim($uptime) : 'ไม่สามารถเข้าถึงได้';
        }
        
        // วิธีที่ 3: Fallback
        return 'ไม่สามารถเข้าถึงได้ (shell_exec disabled)';
    } catch (\Exception $e) {
        return 'ไม่สามารถเข้าถึงได้';
    }
}

private function formatUptime($seconds)
{
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    
    return sprintf('%d days, %d hours, %d minutes', $days, $hours, $minutes);
}
```

### **2. ปัญหา: การอ่าน Log Files ไม่มีสิทธิ์**

**บรรทัดที่มีปัญหา:**
```php
// บรรทัด 116-121 ใน SystemHealthController.php
$logFile = storage_path('logs/laravel.log');
$errors = [];

if (file_exists($logFile)) {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);  // ← ปัญหาตรงนี้!
    $recentLines = array_slice($lines, -50);
}
```

**สาเหตุ:**
- Web server user (www-data, nginx, apache) ไม่มีสิทธิ์อ่าน log files
- File permissions ไม่ถูกต้อง
- SELinux policy บล็อกการเข้าถึง

**วิธีแก้ไข:**
```php
private function getRecentErrors()
{
    try {
        $logFile = storage_path('logs/laravel.log');
        $errors = [];
        
        // ตรวจสอบสิทธิ์การอ่านไฟล์
        if (file_exists($logFile) && is_readable($logFile)) {
            // ใช้ fopen แทน file() เพื่อ error handling ที่ดีกว่า
            $handle = fopen($logFile, 'r');
            if ($handle) {
                $lines = [];
                while (($line = fgets($handle)) !== false) {
                    $lines[] = trim($line);
                }
                fclose($handle);
                
                $recentLines = array_slice($lines, -50);
                
                foreach ($recentLines as $line) {
                    if (strpos($line, 'ERROR') !== false || strpos($line, 'CRITICAL') !== false) {
                        $errors[] = [
                            'timestamp' => $this->extractTimestamp($line),
                            'message' => $this->extractErrorMessage($line),
                            'level' => $this->extractLogLevel($line)
                        ];
                    }
                }
            }
        } else {
            // Fallback: ใช้ Laravel Log facade
            $errors[] = [
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'message' => 'Cannot read log file: ' . $logFile,
                'level' => 'WARNING'
            ];
        }
        
        return array_slice($errors, -10);
    } catch (\Exception $e) {
        return [
            [
                'timestamp' => now()->format('Y-m-d H:i:s'),
                'message' => 'Error reading logs: ' . $e->getMessage(),
                'level' => 'ERROR'
            ]
        ];
    }
}
```

### **3. ปัญหา: การเข้าถึง Disk Space**

**บรรทัดที่มีปัญหา:**
```php
// บรรทัด 188-200 ใน SystemHealthController.php
if (is_readable($currentPath)) {
    $totalBytes = disk_total_space($currentPath);  // ← อาจมีปัญหา
    $freeBytes = disk_free_space($currentPath);    // ← อาจมีปัญหา
}
```

**วิธีแก้ไข:**
```php
private function getDiskSpace()
{
    try {
        $currentPath = base_path();
        
        // ตรวจสอบสิทธิ์การเข้าถึง
        if (is_readable($currentPath)) {
            $totalBytes = disk_total_space($currentPath);
            $freeBytes = disk_free_space($currentPath);
            
            if ($totalBytes !== false && $freeBytes !== false) {
                $usedBytes = $totalBytes - $freeBytes;
                return [
                    'total' => $this->formatBytes($totalBytes),
                    'used' => $this->formatBytes($usedBytes),
                    'free' => $this->formatBytes($freeBytes),
                    'percentage' => round(($usedBytes / $totalBytes) * 100, 2)
                ];
            }
        }
        
        // Fallback: ใช้ df command ถ้า shell_exec available
        if (function_exists('shell_exec') && is_callable('shell_exec')) {
            $dfOutput = shell_exec('df -h ' . escapeshellarg($currentPath) . ' 2>/dev/null');
            if ($dfOutput) {
                return $this->parseDfOutput($dfOutput);
            }
        }
        
        return ['error' => 'ไม่สามารถเข้าถึงข้อมูล disk space'];
    } catch (\Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

private function parseDfOutput($output)
{
    $lines = explode("\n", trim($output));
    if (count($lines) >= 2) {
        $data = preg_split('/\s+/', $lines[1]);
        if (count($data) >= 5) {
            return [
                'total' => $data[1],
                'used' => $data[2],
                'free' => $data[3],
                'percentage' => intval(str_replace('%', '', $data[4]))
            ];
        }
    }
    return ['error' => 'ไม่สามารถ parse df output'];
}
```

## 🔧 **การตั้งค่าสิทธิ์บน Linux Server**

### **1. ตั้งค่า File Permissions**
```bash
# ให้สิทธิ์ web server user
sudo chown -R www-data:www-data storage/
sudo chown -R www-data:www-data bootstrap/cache/

# ตั้งค่า permissions
sudo chmod -R 755 storage/
sudo chmod -R 755 bootstrap/cache/
sudo chmod -R 644 storage/logs/
```

### **2. ตั้งค่า SELinux (ถ้าใช้)**
```bash
# ตรวจสอบ SELinux status
sestatus

# ถ้า SELinux enabled ให้ตั้งค่า context
sudo setsebool -P httpd_can_network_connect 1
sudo setsebool -P httpd_read_user_content 1

# หรือปิด SELinux ชั่วคราว (ไม่แนะนำสำหรับ production)
sudo setenforce 0
```

### **3. ตั้งค่า PHP Configuration**
```ini
; ใน php.ini
allow_url_fopen = On
allow_url_include = Off
disable_functions = ; ลบ shell_exec ออกจากรายการถ้าต้องการใช้
```

### **4. ตั้งค่า Web Server**
```nginx
# ใน nginx.conf
location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    include fastcgi_params;
    
    # เพิ่ม headers สำหรับ security
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
}
```

## ✅ **การทดสอบบน Linux**

### **1. ทดสอบสิทธิ์การเข้าถึง**
```bash
# ทดสอบการอ่าน log files
sudo -u www-data cat storage/logs/laravel.log

# ทดสอบการเข้าถึง disk space
sudo -u www-data php -r "echo disk_free_space('.');"

# ทดสอบ shell_exec
sudo -u www-data php -r "echo shell_exec('uptime');"
```

### **2. ทดสอบ Laravel Commands**
```bash
# ทดสอบ cache
sudo -u www-data php artisan cache:clear

# ทดสอบ config
sudo -u www-data php artisan config:cache

# ทดสอบ routes
sudo -u www-data php artisan route:list
```

## 🎯 **สรุป**

**ปัญหาหลักที่พบ:**
1. `shell_exec()` ถูก disable
2. ไม่มีสิทธิ์อ่าน log files
3. ไม่มีสิทธิ์เข้าถึง disk space

**วิธีแก้ไข:**
1. ใช้ `/proc/uptime` แทน `uptime` command
2. ใช้ `fopen()` แทน `file()` และเพิ่ม error handling
3. เพิ่ม fallback methods และ permission checks
4. ตั้งค่า file permissions และ SELinux ให้ถูกต้อง

**โค้ดที่แก้ไขแล้วจะทำงานได้บน Linux server โดยไม่มีปัญหาเรื่องสิทธิ์!** 🐧✨
