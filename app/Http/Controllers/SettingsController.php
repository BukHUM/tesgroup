<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;

class SettingsController extends Controller
{
    /**
     * Display the settings page.
     */
    public function index()
    {
        $user = Auth::user();
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        
        return view('settings.index', compact('user', 'departments'));
    }

    /**
     * Update notification settings.
     */
    public function updateNotifications(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'transaction_alerts' => 'boolean',
            'system_updates' => 'boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // บันทึกการตั้งค่าการแจ้งเตือน (ในที่นี้จะเก็บใน session หรือตาราง settings ในอนาคต)
        session([
            'settings.notifications' => [
                'email_notifications' => $request->boolean('email_notifications'),
                'sms_notifications' => $request->boolean('sms_notifications'),
                'push_notifications' => $request->boolean('push_notifications'),
                'transaction_alerts' => $request->boolean('transaction_alerts'),
                'system_updates' => $request->boolean('system_updates'),
            ]
        ]);

        return redirect()->route('settings.index')->with('success', 'อัปเดตการตั้งค่าการแจ้งเตือนเรียบร้อยแล้ว');
    }

    /**
     * Update display settings.
     */
    public function updateDisplay(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'theme' => 'required|in:light,dark,auto',
            'language' => 'required|in:th,en',
            'timezone' => 'required|string',
            'date_format' => 'required|in:d/m/Y,m/d/Y,Y-m-d',
            'time_format' => 'required|in:12,24',
        ], [
            'theme.required' => 'กรุณาเลือกธีม',
            'theme.in' => 'ธีมที่เลือกไม่ถูกต้อง',
            'language.required' => 'กรุณาเลือกภาษา',
            'language.in' => 'ภาษาที่เลือกไม่ถูกต้อง',
            'timezone.required' => 'กรุณาเลือกเขตเวลา',
            'date_format.required' => 'กรุณาเลือกรูปแบบวันที่',
            'date_format.in' => 'รูปแบบวันที่ไม่ถูกต้อง',
            'time_format.required' => 'กรุณาเลือกรูปแบบเวลา',
            'time_format.in' => 'รูปแบบเวลาไม่ถูกต้อง',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // บันทึกการตั้งค่าการแสดงผล
        session([
            'settings.display' => [
                'theme' => $request->theme,
                'language' => $request->language,
                'timezone' => $request->timezone,
                'date_format' => $request->date_format,
                'time_format' => $request->time_format,
            ]
        ]);

        return redirect()->route('settings.index')->with('success', 'อัปเดตการตั้งค่าการแสดงผลเรียบร้อยแล้ว');
    }

    /**
     * Update security settings.
     */
    public function updateSecurity(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'two_factor_auth' => 'boolean',
            'login_notifications' => 'boolean',
            'session_timeout' => 'required|integer|min:15|max:480',
        ], [
            'session_timeout.required' => 'กรุณาระบุเวลาหมดอายุของเซสชัน',
            'session_timeout.integer' => 'เวลาหมดอายุต้องเป็นตัวเลข',
            'session_timeout.min' => 'เวลาหมดอายุต้องไม่น้อยกว่า 15 นาที',
            'session_timeout.max' => 'เวลาหมดอายุต้องไม่เกิน 480 นาที (8 ชั่วโมง)',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // บันทึกการตั้งค่าความปลอดภัย
        session([
            'settings.security' => [
                'two_factor_auth' => $request->boolean('two_factor_auth'),
                'login_notifications' => $request->boolean('login_notifications'),
                'session_timeout' => $request->session_timeout,
            ]
        ]);

        return redirect()->route('settings.index')->with('success', 'อัปเดตการตั้งค่าความปลอดภัยเรียบร้อยแล้ว');
    }

    /**
     * Export user data.
     */
    public function exportData()
    {
        $user = Auth::user();
        // User data is already loaded
        
        $data = [
            'user_info' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'department' => $user->department,
                'created_at' => $user->created_at,
                'last_login' => now(),
            ],
            'user_level' => $user->user_level,
            'settings' => session('settings', []),
            'exported_at' => now(),
        ];

        $filename = 'user_data_' . $user->id . '_' . now()->format('Y-m-d_H-i-s') . '.json';
        
        return response()->json($data, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Clear user data.
     */
    public function clearData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'confirm_clear' => 'required|accepted',
        ], [
            'confirm_clear.required' => 'กรุณายืนยันการลบข้อมูล',
            'confirm_clear.accepted' => 'กรุณายืนยันการลบข้อมูล',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // ล้างข้อมูลการตั้งค่าใน session
        session()->forget('settings');
        
        return redirect()->route('settings.index')->with('success', 'ล้างข้อมูลการตั้งค่าเรียบร้อยแล้ว');
    }





    /**
     * Display backup management page.
     */
    public function backup()
    {
        $backups = $this->getBackupFiles();
        return view('settings.backup', compact('backups'));
    }

    /**
     * Create a new backup.
     */
    public function createBackup()
    {
        try {
            // Check if exec is available
            if (!function_exists('exec') || !is_callable('exec')) {
                return redirect()->route('settings.backup')->with('error', 'ไม่สามารถสร้างสำรองข้อมูลได้ (exec function ถูก disable)');
            }
            
            $filename = 'backup_' . now()->format('Y-m-d_H-i-s') . '.sql';
            $path = 'backups/' . $filename;
            
            // Create backup directory if not exists
            if (!Storage::exists('backups')) {
                Storage::makeDirectory('backups');
            }

            // Generate SQL dump
            $command = sprintf(
                'mysqldump --user=%s --password=%s --host=%s %s > %s',
                config('database.connections.mysql.username'),
                config('database.connections.mysql.password'),
                config('database.connections.mysql.host'),
                config('database.connections.mysql.database'),
                storage_path('app/' . $path)
            );

            exec($command, $output, $returnCode);

            if ($returnCode === 0) {
                return redirect()->route('settings.backup')->with('success', 'สร้างสำรองข้อมูลเรียบร้อยแล้ว');
            } else {
                return redirect()->route('settings.backup')->with('error', 'เกิดข้อผิดพลาดในการสร้างสำรองข้อมูล');
            }
        } catch (\Exception $e) {
            return redirect()->route('settings.backup')->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    /**
     * Download a backup file.
     */
    public function downloadBackup($filename)
    {
        $path = 'backups/' . $filename;
        
        if (!Storage::exists($path)) {
            return redirect()->route('settings.backup')->with('error', 'ไม่พบไฟล์สำรองข้อมูล');
        }

        return Storage::download($path);
    }

    /**
     * Delete a backup file.
     */
    public function deleteBackup($filename)
    {
        $path = 'backups/' . $filename;
        
        if (Storage::exists($path)) {
            Storage::delete($path);
            return redirect()->route('settings.backup')->with('success', 'ลบไฟล์สำรองข้อมูลเรียบร้อยแล้ว');
        }

        return redirect()->route('settings.backup')->with('error', 'ไม่พบไฟล์สำรองข้อมูล');
    }

    /**
     * Display audit log page.
     */
    public function auditLog(Request $request)
    {
        $query = DB::table('audit_logs')
            ->select('*')
            ->orderBy('created_at', 'desc');

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by action
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $auditLogs = $query->paginate(20);
        $users = DB::table('tb_user')->select('id', 'uname', 'full_name')->get();

        return view('settings.audit-log', compact('auditLogs', 'users'));
    }

    /**
     * Get backup files list.
     */
    private function getBackupFiles()
    {
        $files = [];
        
        if (Storage::exists('backups')) {
            $files = collect(Storage::files('backups'))
                ->map(function ($file) {
                    return [
                        'name' => basename($file),
                        'path' => $file,
                        'size' => Storage::size($file),
                        'created_at' => Storage::lastModified($file),
                    ];
                })
                ->sortByDesc('created_at')
                ->values();
        }

        return $files;
    }

    /**
     * Clear system cache.
     */
    public function clearCache()
    {
        try {
            // Clear application cache
            Artisan::call('cache:clear');
            
            // Clear config cache
            Artisan::call('config:clear');
            
            // Clear route cache
            Artisan::call('route:clear');
            
            // Clear view cache
            Artisan::call('view:clear');
            
            // Clear compiled services
            Artisan::call('clear-compiled');
            
            // Optimize for production (optional)
            // Artisan::call('optimize');

            return response()->json([
                'success' => true,
                'message' => 'ล้าง cache เรียบร้อยแล้ว'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการล้าง cache: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display system information page.
     */
    public function systemInfo()
    {
        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'server_os' => PHP_OS,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'database_driver' => config('database.default'),
            'database_version' => $this->getDatabaseVersion(),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue_driver' => config('queue.default'),
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug'),
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone'),
            'locale' => config('app.locale'),
            'disk_space' => $this->getDiskSpace(),
            'memory_usage' => $this->getMemoryUsage(),
            'uptime' => $this->getSystemUptime(),
        ];

        return view('settings.system-info', compact('systemInfo'));
    }

    /**
     * Get database version.
     */
    private function getDatabaseVersion()
    {
        try {
            $version = DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown';
            return $version;
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Get disk space information.
     */
    private function getDiskSpace()
    {
        try {
            // Try to get disk space from current directory first (safer)
            $currentPath = base_path();
            
            // Check if we can access current directory
            if (is_readable($currentPath)) {
                $totalBytes = disk_total_space($currentPath);
                $freeBytes = disk_free_space($currentPath);
            } else {
                // Fallback: try to get from storage directory
                $storagePath = storage_path();
                if (is_readable($storagePath)) {
                    $totalBytes = disk_total_space($storagePath);
                    $freeBytes = disk_free_space($storagePath);
                } else {
                    // If all else fails, return unknown values
                    return [
                        'total' => 'ไม่สามารถเข้าถึงได้',
                        'used' => 'ไม่สามารถเข้าถึงได้',
                        'free' => 'ไม่สามารถเข้าถึงได้',
                        'percentage' => 0
                    ];
                }
            }
            
            if ($totalBytes === false || $freeBytes === false) {
                return [
                    'total' => 'ไม่สามารถเข้าถึงได้',
                    'used' => 'ไม่สามารถเข้าถึงได้',
                    'free' => 'ไม่สามารถเข้าถึงได้',
                    'percentage' => 0
                ];
            }
            
            $usedBytes = $totalBytes - $freeBytes;

            return [
                'total' => $this->formatBytes($totalBytes),
                'used' => $this->formatBytes($usedBytes),
                'free' => $this->formatBytes($freeBytes),
                'percentage' => round(($usedBytes / $totalBytes) * 100, 2)
            ];
        } catch (\Exception $e) {
            // Return safe fallback values
            return [
                'total' => 'ไม่สามารถเข้าถึงได้ (open_basedir restriction)',
                'used' => 'ไม่สามารถเข้าถึงได้',
                'free' => 'ไม่สามารถเข้าถึงได้',
                'percentage' => 0
            ];
        }
    }

    /**
     * Get memory usage information.
     */
    private function getMemoryUsage()
    {
        $memoryUsage = memory_get_usage(true);
        $peakMemoryUsage = memory_get_peak_usage(true);

        return [
            'current' => $this->formatBytes($memoryUsage),
            'peak' => $this->formatBytes($peakMemoryUsage)
        ];
    }

    /**
     * Get system uptime.
     */
    private function getSystemUptime()
    {
        try {
            // Check if shell_exec is available
            if (!function_exists('shell_exec') || !is_callable('shell_exec')) {
                return 'ไม่สามารถเข้าถึงได้ (shell_exec ถูก disable)';
            }
            
            if (PHP_OS_FAMILY === 'Windows') {
                $uptime = shell_exec('wmic os get lastbootuptime /value');
                return 'Windows - Uptime not available';
            } else {
                $uptime = shell_exec('uptime');
                return $uptime ? trim($uptime) : 'ไม่สามารถเข้าถึงได้';
            }
        } catch (\Exception $e) {
            return 'ไม่สามารถเข้าถึงได้ (shell_exec error)';
        }
    }

    /**
     * Format bytes to human readable format.
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
