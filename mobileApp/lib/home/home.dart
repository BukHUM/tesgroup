import 'dart:async';
import 'package:flutter/material.dart';
import '../utils/localdata.services.dart';
import '../transactions/transactions.dart';
import '../hospitals/hospitals.page.dart';
import '../reqchangepos/reqchangepos.page.dart';
import '../login/login.dart';
import '../utils/debug_helper.dart';

class Home extends StatefulWidget {
  @override
  _HomeState createState() => _HomeState();
}

class _HomeState extends State<Home> {
  String? _userName;
  String? _userRole;
  bool _isLoading = true;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    DebugHelper.log('Home initState', tag: 'HOME');
    _loadUserData();
    _startDateTimeTimer();
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  void _startDateTimeTimer() {
    _timer = Timer.periodic(Duration(seconds: 1), (timer) {
      if (mounted) {
        setState(() {
          // Trigger rebuild to update datetime
        });
      }
    });
  }

  Future<void> _loadUserData() async {
    DebugHelper.log('Loading user data', tag: 'HOME');
    
    try {
      // Get user data from login response
      final userData = await LocalDataServices.getUserData();
      if (userData != null && userData['user'] != null) {
        var user = userData['user'];
        _userName = user['full_name'] ?? user['uname'] ?? 'ผู้ใช้งาน';
        _userRole = user['user_level'] ?? 'ผู้ใช้งาน';
      } else {
        _userName = 'ผู้ใช้งาน';
        _userRole = 'ผู้ใช้งาน';
      }
      
      DebugHelper.log('User data loaded - userName: $_userName, userRole: $_userRole', tag: 'HOME');
      
      setState(() {
        _isLoading = false;
      });
    } catch (e) {
      DebugHelper.logError('Failed to load user data', error: e, tag: 'HOME');
      setState(() {
        _userName = 'ผู้ใช้งาน';
        _userRole = 'ผู้ใช้งาน';
        _isLoading = false;
      });
    }
  }

  void _navigateToPage(Widget page) {
    DebugHelper.logNavigation('Home', page.runtimeType.toString(), tag: 'HOME');
    Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => page),
    );
  }

  void _showUserMenu() {
    DebugHelper.logUserAction('User Menu Opened', tag: 'HOME');
    
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (context) => Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.only(
            topLeft: Radius.circular(20),
            topRight: Radius.circular(20),
          ),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            // Handle bar
            Container(
              margin: EdgeInsets.only(top: 8),
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.grey[300],
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            // User info
            Padding(
              padding: EdgeInsets.all(16),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 24,
                    backgroundColor: Colors.green[100],
                    child: Icon(
                      Icons.person,
                      size: 24,
                      color: Colors.green[600],
                    ),
                  ),
                  SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _userName ?? 'ผู้ใช้งาน',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                            color: Colors.grey[800],
                          ),
                        ),
                        if (_userRole != null)
                          Text(
                            _userRole!,
                            style: TextStyle(
                              fontSize: 12,
                              color: Colors.grey[600],
                            ),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Divider(height: 1),
            // Menu items
            ListTile(
              leading: Icon(Icons.refresh, color: Colors.blue),
              title: Text('รีเฟรชข้อมูล'),
              onTap: () {
                Navigator.pop(context);
                _loadUserData();
              },
            ),
            ListTile(
              leading: Icon(Icons.settings, color: Colors.grey[600]),
              title: Text('ตั้งค่า'),
              onTap: () {
                Navigator.pop(context);
                // TODO: Navigate to settings
              },
            ),
            ListTile(
              leading: Icon(Icons.logout, color: Colors.red),
              title: Text('ออกจากระบบ'),
              onTap: () {
                Navigator.pop(context);
                _logout();
              },
            ),
            SizedBox(height: 16),
          ],
        ),
      ),
    );
  }

  void _logout() {
    DebugHelper.logUserAction('Logout Dialog Opened', tag: 'HOME');
    
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('ออกจากระบบ'),
        content: Text('คุณต้องการออกจากระบบหรือไม่?'),
        actions: [
          TextButton(
            onPressed: () {
              DebugHelper.logUserAction('Logout Cancelled', tag: 'HOME');
              Navigator.pop(context);
            },
            child: Text('ยกเลิก'),
          ),
          ElevatedButton(
            onPressed: () async {
              DebugHelper.logUserAction('Logout Confirmed', tag: 'HOME');
              await LocalDataServices.clear();
              DebugHelper.log('User data cleared', tag: 'HOME');
              Navigator.pushAndRemoveUntil(
                context,
                MaterialPageRoute(builder: (context) => Login()),
                (route) => false,
              );
            },
            child: Text('ออกจากระบบ'),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMenuCard({
    required String title,
    required String subtitle,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
  }) {
    return Card(
      elevation: 4,
      margin: EdgeInsets.zero,
      child: InkWell(
        onTap: () {
          DebugHelper.logUserAction('Menu Card Tapped', data: {'title': title}, tag: 'HOME');
          onTap();
        },
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: EdgeInsets.all(16),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            gradient: LinearGradient(
              colors: [color.withValues(alpha: 0.1), color.withValues(alpha: 0.05)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 40,
                color: color,
              ),
              SizedBox(height: 12),
              Text(
                title,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                  color: Colors.grey[800],
                  height: 1.3,
                ),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSingleItem({
    required String title,
    required String subtitle,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
  }) {
    return Card(
      elevation: 4,
      margin: EdgeInsets.zero,
      child: InkWell(
        onTap: () {
          DebugHelper.logUserAction('Single Item Tapped', data: {'title': title}, tag: 'HOME');
          onTap();
        },
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: EdgeInsets.all(20),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            gradient: LinearGradient(
              colors: [color.withValues(alpha: 0.1), color.withValues(alpha: 0.05)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
          child: Row(
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(12),
                  gradient: LinearGradient(
                    colors: [color.withValues(alpha: 0.2), color.withValues(alpha: 0.1)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                ),
                child: Icon(
                  icon,
                  size: 24,
                  color: color,
                ),
              ),
              SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w500,
                        color: Colors.grey[800],
                      ),
                    ),
                    SizedBox(height: 4),
                    Text(
                      subtitle,
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.grey[600],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  String _getThaiDateTime() {
    final now = DateTime.now();
    final thaiYear = now.year + 543; // แปลงเป็น พ.ศ.
    
    final thaiMonths = [
      'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
      'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];
    
    final thaiDays = [
      'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์', 'อาทิตย์'
    ];
    
    final dayOfWeek = thaiDays[now.weekday - 1];
    final month = thaiMonths[now.month - 1];
    
    return 'วัน$dayOfWeekที่ ${now.day} $month พ.ศ. $thaiYear';
  }

  String _getThaiTime() {
    final now = DateTime.now();
    final hour = now.hour.toString().padLeft(2, '0');
    final minute = now.minute.toString().padLeft(2, '0');
    final second = now.second.toString().padLeft(2, '0');
    
    return '$hour:$minute:$second น.';
  }

  void _showComingSoon(String feature) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('ฟีเจอร์นี้กำลังพัฒนา'),
        content: Text('$feature จะพร้อมใช้งานในเร็วๆ นี้'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('ตกลง'),
          ),
        ],
      ),
    );
  }


  Widget _buildDateTimeSection() {
    return Container(
      margin: EdgeInsets.fromLTRB(16, 20, 16, 16),
      child: Container(
        width: double.infinity,
        padding: EdgeInsets.all(20),
        decoration: BoxDecoration(
          color: Colors.green[50],
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: Colors.green[200]!),
          boxShadow: [
            BoxShadow(
              color: Colors.green.withOpacity(0.1),
              blurRadius: 8,
              offset: Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          children: [
            Text(
              _getThaiDateTime(),
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
                color: Colors.green[800],
              ),
              textAlign: TextAlign.center,
            ),
            SizedBox(height: 8),
            Text(
              _getThaiTime(),
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w500,
                color: Colors.green[700],
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickActions() {
    return Container(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Grid Menu Items (2x2)
          GridView.count(
            shrinkWrap: true,
            physics: NeverScrollableScrollPhysics(),
            crossAxisCount: 2,
            childAspectRatio: 1.2,
            mainAxisSpacing: 12,
            crossAxisSpacing: 12,
            children: [
              _buildMenuCard(
                title: 'รายการเก็บขน\nโรงพยาบาล',
                subtitle: '',
                icon: Icons.local_hospital,
                color: Colors.green,
                onTap: () => _navigateToPage(HospitalsPage()),
              ),
              _buildMenuCard(
                title: 'รายการส่งมูลฝอย\nโรงงานเผา',
                subtitle: '',
                icon: Icons.factory,
                color: Colors.blue,
                onTap: () => _navigateToPage(Transaction()),
              ),
              _buildMenuCard(
                title: 'สแกนบัตรเข้างาน\nนำอุปกรณ์ขึ้นรถ',
                subtitle: '',
                icon: Icons.qr_code_scanner,
                color: Colors.orange,
                onTap: () => _showComingSoon('สแกนบัตรเข้างาน'),
              ),
              _buildMenuCard(
                title: 'เก็บน้ำหนักถัง\nครั้งแรก',
                subtitle: '',
                icon: Icons.scale,
                color: Colors.purple,
                onTap: () => _showComingSoon('เก็บน้ำหนักถัง'),
              ),
            ],
          ),
          SizedBox(height: 16),
          // Single Column Items
          _buildSingleItem(
            title: 'ร้องขอเปลี่ยนข้อมูลถัง',
            subtitle: 'ส่งคำร้องขอแก้ไขข้อมูลถัง',
            icon: Icons.swap_horiz,
            color: Colors.brown,
            onTap: () => _navigateToPage(ReqChangePosPage()),
          ),
          SizedBox(height: 12),
          _buildSingleItem(
            title: 'ออกจากระบบ',
            subtitle: 'ลงชื่อออกจากระบบ',
            icon: Icons.logout,
            color: Colors.red,
            onTap: _logout,
          ),
        ],
      ),
    );
  }

  Widget _buildStats() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 8, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.only(
          topLeft: Radius.circular(16),
          topRight: Radius.circular(16),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.grey.withOpacity(0.15),
            blurRadius: 8,
            offset: Offset(0, -2),
          ),
        ],
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          _buildStatItem(
            icon: Icons.assignment,
            label: 'งานทั้งหมด',
            value: '0',
            color: Colors.green,
          ),
          _buildStatItem(
            icon: Icons.check_circle,
            label: 'เสร็จแล้ว',
            value: '0',
            color: Colors.blue,
          ),
          _buildStatItem(
            icon: Icons.local_hospital,
            label: 'โรงพยาบาล',
            value: '0',
            color: Colors.purple,
          ),
          _buildStatItem(
            icon: Icons.factory,
            label: 'โรงงาน',
            value: '0',
            color: Colors.orange,
          ),
        ],
      ),
    );
  }

  Widget _buildStatItem({
    required IconData icon,
    required String label,
    required String value,
    required Color color,
  }) {
    return Expanded(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: color, size: 18),
          SizedBox(height: 4),
          Text(
            value,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: color,
            ),
          ),
          Text(
            label,
            style: TextStyle(
              fontSize: 9,
              color: Colors.grey[600],
            ),
            textAlign: TextAlign.center,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return Scaffold(
        body: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              CircularProgressIndicator(),
              SizedBox(height: 16),
              Text('กำลังโหลดข้อมูล...'),
            ],
          ),
        ),
      );
    }

    return Scaffold(
      body: Column(
        children: [
          // Single Sticky Header
          Container(
            height: 60,
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [Colors.green[700]!, Colors.green[600]!],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.green.withOpacity(0.3),
                  blurRadius: 8,
                  offset: Offset(0, 2),
                ),
              ],
            ),
            child: SafeArea(
              child: Padding(
                padding: EdgeInsets.symmetric(horizontal: 16),
                child: Row(
                  children: [
                    // Left side - App info
                    Row(
                      children: [
                        Icon(
                          Icons.home,
                          color: Colors.white,
                          size: 24,
                        ),
                        SizedBox(width: 12),
                        Text(
                          'TES Group',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    Spacer(),
                    // Right side - User menu button
                    InkWell(
                      onTap: _showUserMenu,
                      borderRadius: BorderRadius.circular(20),
                      child: Container(
                        padding: EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.2),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            CircleAvatar(
                              radius: 14,
                              backgroundColor: Colors.white,
                              child: Icon(
                                Icons.person,
                                size: 14,
                                color: Colors.green[600],
                              ),
                            ),
                            SizedBox(width: 6),
                            Icon(
                              Icons.keyboard_arrow_down,
                              color: Colors.white,
                              size: 16,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          // Scrollable Content
          Expanded(
            child: SingleChildScrollView(
              child: Column(
                children: [
                  _buildDateTimeSection(),
                  _buildQuickActions(),
                ],
              ),
            ),
          ),
          // Sticky Footer with Stats
          _buildStats(),
        ],
      ),
    );
  }
}