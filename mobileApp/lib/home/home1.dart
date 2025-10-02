import 'package:flutter/material.dart';
import '../utils/localdata.services.dart';
import '../transactions/transactions.dart';
import '../hospitals/hospitals.page.dart';
import '../hosptransaction/hosptransaction.page.dart';
import '../manual/manual.page.dart';
import '../reqchangepos/reqchangepos.page.dart';
import '../signature/signature.page.dart';
import '../login/login.dart';
import '../utils/debug_helper.dart';

class MyHome extends StatefulWidget {
  @override
  _MyHomeState createState() => _MyHomeState();
}

class _MyHomeState extends State<MyHome> {
  String? _userName;
  String? _userRole;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    DebugHelper.log('MyHome initState', tag: 'MYHOME');
    _loadUserData();
  }

  Future<void> _loadUserData() async {
    DebugHelper.log('Loading user data', tag: 'MYHOME');
    
    try {
      var userName = await LocalDataServices.getString('user_name');
      var userRole = await LocalDataServices.getString('user_role');
      
      DebugHelper.log('User data loaded - userName: $userName, userRole: $userRole', tag: 'MYHOME');
      
      setState(() {
        _userName = userName;
        _userRole = userRole;
        _isLoading = false;
      });
    } catch (e) {
      DebugHelper.logError('Failed to load user data', error: e, tag: 'MYHOME');
      setState(() {
        _isLoading = false;
      });
    }
  }

  void _navigateToPage(Widget page) {
    DebugHelper.logNavigation('MyHome', page.runtimeType.toString(), tag: 'MYHOME');
    Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => page),
    );
  }

  void _logout() {
    DebugHelper.logUserAction('Logout Dialog Opened', tag: 'MYHOME');
    
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('ออกจากระบบ'),
        content: Text('คุณต้องการออกจากระบบหรือไม่?'),
        actions: [
          TextButton(
            onPressed: () {
              DebugHelper.logUserAction('Logout Cancelled', tag: 'MYHOME');
              Navigator.pop(context);
            },
            child: Text('ยกเลิก'),
          ),
          ElevatedButton(
            onPressed: () async {
              DebugHelper.logUserAction('Logout Confirmed', tag: 'MYHOME');
              await LocalDataServices.clear();
              DebugHelper.log('User data cleared', tag: 'MYHOME');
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
      margin: EdgeInsets.all(8),
      child: InkWell(
        onTap: () {
          DebugHelper.logUserAction('Menu Card Tapped', data: {'title': title}, tag: 'MYHOME');
          onTap();
        },
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: EdgeInsets.all(16),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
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
                size: 48,
                color: color,
              ),
              SizedBox(height: 12),
              Text(
                title,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: color,
                ),
                textAlign: TextAlign.center,
              ),
              SizedBox(height: 4),
              Text(
                subtitle,
                style: TextStyle(
                  fontSize: 12,
                  color: Colors.grey[600],
                ),
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildUserInfo() {
    return Container(
      width: double.infinity,
      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.green[600]!, Colors.green[400]!],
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
      child: Row(
        children: [
          CircleAvatar(
            radius: 24,
            backgroundColor: Colors.white,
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
                  'ยินดีต้อนรับ',
                  style: TextStyle(
                    color: Colors.white70,
                    fontSize: 12,
                  ),
                ),
                Text(
                  _userName ?? 'ผู้ใช้งาน',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                if (_userRole != null)
                  Text(
                    _userRole!,
                    style: TextStyle(
                      color: Colors.white70,
                      fontSize: 10,
                    ),
                  ),
              ],
            ),
          ),
          IconButton(
            onPressed: _logout,
            icon: Icon(Icons.logout, color: Colors.white, size: 20),
            tooltip: 'ออกจากระบบ',
            padding: EdgeInsets.all(8),
            constraints: BoxConstraints(minWidth: 40, minHeight: 40),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickActions() {
    return Container(
      padding: EdgeInsets.fromLTRB(16, 20, 16, 20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'เมนูหลัก',
            style: TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: Colors.grey[800],
            ),
          ),
          SizedBox(height: 16),
          GridView.count(
            shrinkWrap: true,
            physics: NeverScrollableScrollPhysics(),
            crossAxisCount: 2,
            childAspectRatio: 1.2,
            children: [
              _buildMenuCard(
                title: 'รายการงาน',
                subtitle: 'ดูรายการงานทั้งหมด',
                icon: Icons.assignment,
                color: Colors.green,
                onTap: () => _navigateToPage(Transaction()),
              ),
              _buildMenuCard(
                title: 'โรงพยาบาล',
                subtitle: 'จัดการข้อมูลโรงพยาบาล',
                icon: Icons.local_hospital,
                color: Colors.blue,
                onTap: () => _navigateToPage(HospitalsPage()),
              ),
              _buildMenuCard(
                title: 'ธุรกรรมโรงพยาบาล',
                subtitle: 'จัดการธุรกรรมโรงพยาบาล',
                icon: Icons.medical_services,
                color: Colors.purple,
                onTap: () => _navigateToPage(HospTransaction(
                  parameters: {},
                  resultTransactionEMP: null,
                  signatureType: 'hospital',
                )),
              ),
              _buildMenuCard(
                title: 'โหมดแมนนวล',
                subtitle: 'กรอกข้อมูลด้วยตนเอง',
                icon: Icons.edit,
                color: Colors.orange,
                onTap: () => _navigateToPage(ManualPage()),
              ),
              _buildMenuCard(
                title: 'ขอเปลี่ยน POS',
                subtitle: 'ขอเปลี่ยนจุดขาย',
                icon: Icons.swap_horiz,
                color: Colors.teal,
                onTap: () => _navigateToPage(ReqChangePosPage()),
              ),
              _buildMenuCard(
                title: 'ลายเซ็น',
                subtitle: 'สร้างลายเซ็นดิจิทัล',
                icon: Icons.draw,
                color: Colors.indigo,
                onTap: () => _navigateToPage(SignaturePage(
                  signatureType: 'general',
                )),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildStats() {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.only(
          topLeft: Radius.circular(20),
          topRight: Radius.circular(20),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.grey.withOpacity(0.2),
            blurRadius: 10,
            offset: Offset(0, -2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'สถิติ',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: Colors.grey[800],
            ),
          ),
          SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _buildStatItem(
                icon: Icons.assignment,
                label: 'งานทั้งหมด',
                value: '0',
                color: Colors.green,
              ),
              _buildStatItem(
                icon: Icons.local_hospital,
                label: 'โรงพยาบาล',
                value: '0',
                color: Colors.blue,
              ),
              _buildStatItem(
                icon: Icons.check_circle,
                label: 'เสร็จสิ้น',
                value: '0',
                color: Colors.orange,
              ),
            ],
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
    return Column(
      children: [
        Icon(icon, color: color, size: 20),
        SizedBox(height: 6),
        Text(
          value,
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: color,
          ),
        ),
        Text(
          label,
          style: TextStyle(
            fontSize: 10,
            color: Colors.grey[600],
          ),
        ),
      ],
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
          // Sticky Header with User Info
          Container(
            child: Column(
              children: [
                // App Bar
                Container(
                  height: 56,
                  decoration: BoxDecoration(
                    color: Colors.green[700],
                    boxShadow: [
                      BoxShadow(
                        color: Colors.green.withOpacity(0.3),
                        blurRadius: 4,
                        offset: Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Row(
                    children: [
                      SizedBox(width: 16),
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
                      Spacer(),
                      IconButton(
                        onPressed: () {
                          // Add refresh functionality
                          _loadUserData();
                        },
                        icon: Icon(Icons.refresh, color: Colors.white),
                        tooltip: 'รีเฟรช',
                      ),
                      SizedBox(width: 8),
                    ],
                  ),
                ),
                // User Info Header
                _buildUserInfo(),
              ],
            ),
          ),
          // Scrollable Content
          Expanded(
            child: SingleChildScrollView(
              child: _buildQuickActions(),
            ),
          ),
          // Sticky Footer with Stats
          _buildStats(),
        ],
      ),
    );
  }
}