import 'package:flutter/material.dart';
import '../home/home.dart';
import '../manual/manual.page.dart';
import '../utils/services.dart';
import '../utils/localdata.services.dart';
import '../utils/debug_helper.dart';
import '../utils/app_colors.dart';
import '../utils/app_typography.dart';

class Login extends StatefulWidget {
  @override
  _LoginState createState() => _LoginState();
}

class _LoginState extends State<Login> {
  final TextEditingController _usernameController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  final _formKey = GlobalKey<FormState>();
  bool isLoading = false;
  bool obscurePassword = true;

  @override
  void initState() {
    super.initState();
    // Initialize local data services
    LocalDataServices.init();
    // Check if user is already logged in
    checkExistingLogin();
  }

  Future<void> checkExistingLogin() async {
    try {
      final userData = await LocalDataServices.getUserData();
      if (userData != null && userData['isLoggedIn'] == true) {
        // User is already logged in, navigate to home
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => Home()),
        );
      }
    } catch (e) {
      // Ignore error, user needs to login
    }
  }

  Future<void> _login() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      isLoading = true;
    });

    try {
      var loginData = {
        'uname': _usernameController.text.trim(),
        'password': _passwordController.text.trim(),
      };

      DebugHelper.logUserAction('Login Attempt', data: {'username': _usernameController.text.trim()});
      DebugHelper.logApi('POST', '/auth/login', data: loginData);

      var response = await Services.postData(loginData, endpoint: '/auth/login');

      if (Services.isSuccess(response)) {
        var responseData = Services.parseResponse(response);
        
        DebugHelper.logApiResponse('POST', '/auth/login', response.statusCode, response.body);

        if (Services.isApiSuccess(responseData)) {
          // Login successful
          var userData = responseData['user']?[0];
          if (userData != null) {
            // Save user data to local storage
            await LocalDataServices.saveUserData({
              'isLoggedIn': true,
              'user': userData,
              'token': responseData['tes_token'],
              'secret': responseData['secret'],
              'loginTime': DateTime.now().toIso8601String(),
            });

            // Save token for API calls (ใช้ original_token ที่ไม่ได้เข้ารหัส)
            await LocalDataServices.saveString('auth_token', responseData['original_token'] ?? '');
            await LocalDataServices.saveString('auth_secret', responseData['secret'] ?? '');

            DebugHelper.logUserAction('Login Success', data: {'user_id': userData['id']});
            Services.showSuccessToast('เข้าสู่ระบบสำเร็จ');
            
            Navigator.pushReplacement(
              context,
              MaterialPageRoute(builder: (context) => Home()),
            );
          } else {
            DebugHelper.logError('Login Failed', error: 'Invalid user data');
            Services.showErrorToast('ข้อมูลผู้ใช้ไม่ถูกต้อง');
          }
        } else {
          DebugHelper.logError('Login Failed', error: responseData['message']);
          setState(() {
            loginAlert = '* ไอดีพนักงานหรือรหัสผ่านไม่ถูกต้อง!!!';
            if (responseData['message'] != null) {
              loginAlert += ' [' + responseData['message'].toString() + ']';
            }
          });
          _passwordController.text = '';
        }
      } else {
        DebugHelper.logError('Server Error', error: 'Status: ${response.statusCode}');
        setState(() {
          loginAlert = '* ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้';
        });
        _passwordController.text = '';
      }
    } catch (e) {
      DebugHelper.logError('Login Exception', error: e);
      setState(() {
        loginAlert = '* เกิดข้อผิดพลาด: ' + Services.handleError(e);
      });
      _passwordController.text = '';
    } finally {
      setState(() {
        isLoading = false;
      });
    }
  }


  Widget myLogo() {
    return Container(
      width: 100.0,
      height: 100.0,
      decoration: BoxDecoration(
        color: AppColors.primary100,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: AppColors.shadow,
            blurRadius: 10,
            offset: Offset(0, 5),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(20),
        child: Container(
          decoration: BoxDecoration(
            gradient: AppColors.primaryGradient,
          ),
          child: Center(
            child: Icon(
              Icons.recycling,
              size: 50,
              color: Colors.white,
            ),
          ),
        ),
      ),
    );
  }

  Widget myProgramName() {
    return Column(
      children: [
        Text(
          'TES Group',
          style: AppTypography.appTitle.copyWith(
            color: AppColors.primary700,
          ),
        ),
        SizedBox(height: 4),
        Text(
          'ระบบบริหารจัดการมูลฝอย',
          style: AppTypography.appSubtitle.copyWith(
            color: AppColors.textSecondary,
          ),
        ),
      ],
    );
  }

  Widget myInputUserName() {
    return Container(
      width: 280.0,
      child: TextFormField(
        controller: _usernameController,
        enabled: !isLoading,
        style: TextStyle(fontSize: 16),
        decoration: InputDecoration(
          prefixIcon: Icon(
            Icons.person_outline,
            color: AppColors.primary600,
            size: 24,
          ),
          labelText: 'ไอดีพนักงาน',
          hintText: 'กรุณาใส่ไอดีพนักงาน',
          labelStyle: AppTypography.inputLabel.copyWith(
            color: AppColors.primary600,
          ),
          hintStyle: AppTypography.inputHint.copyWith(
            color: AppColors.textTertiary,
          ),
          filled: true,
          fillColor: AppColors.surfaceVariant,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.border),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.border),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.borderFocus, width: 2),
          ),
          errorBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.error),
          ),
          focusedErrorBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: AppColors.error, width: 2),
          ),
          contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        ),
        validator: (value) {
          if (value == null || value.trim().isEmpty) {
            return 'กรุณาใส่ไอดีพนักงาน';
          }
          return null;
        },
      ),
    );
  }

  Widget myInputPassWord() {
    return Container(
      width: 280.0,
      child: TextFormField(
        controller: _passwordController,
        enabled: !isLoading,
        obscureText: obscurePassword,
        style: TextStyle(fontSize: 16),
        decoration: InputDecoration(
          prefixIcon: Icon(
            Icons.lock_outline,
            color: Colors.green.shade600,
            size: 24,
          ),
          labelText: 'รหัสผ่าน',
          hintText: 'กรุณาใส่รหัสผ่าน',
          labelStyle: TextStyle(
            color: Colors.green.shade600,
            fontSize: 14,
          ),
          hintStyle: TextStyle(
            color: Colors.grey.shade400,
            fontSize: 14,
          ),
          suffixIcon: IconButton(
            icon: Icon(
              obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined,
              color: Colors.grey.shade600,
              size: 20,
            ),
            onPressed: () {
              setState(() {
                obscurePassword = !obscurePassword;
              });
            },
          ),
          filled: true,
          fillColor: Colors.grey.shade50,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.grey.shade300),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.green.shade600, width: 2),
          ),
          errorBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.red.shade400),
          ),
          focusedErrorBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide(color: Colors.red.shade400, width: 2),
          ),
          contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        ),
        validator: (value) {
          if (value == null || value.trim().isEmpty) {
            return 'กรุณาใส่รหัสผ่าน';
          }
          return null;
        },
        onFieldSubmitted: (_) => _login(),
      ),
    );
  }

  Widget myButtonLogin() {
    return Container(
      width: 280.0,
      height: 50.0,
      child: ElevatedButton(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.primary600,
          foregroundColor: Colors.white,
          elevation: 2,
          shadowColor: AppColors.shadow,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        onPressed: isLoading ? null : _login,
        child: isLoading
            ? SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                ),
              )
            : Text(
                'เข้าสู่ระบบ',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                ),
              ),
      ),
    );
  }

  Widget myButtonClear() {
    return Container(
      width: 280.0,
      height: 45.0,
      child: OutlinedButton(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.textSecondary,
          side: BorderSide(color: AppColors.border),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        onPressed: isLoading ? null : () {
          _usernameController.text = '';
          _passwordController.text = '';
        },
        child: Text(
          'เคลียร์',
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.w500,
          ),
        ),
      ),
    );
  }

  Widget myButtonManualPage() {
    return Container(
      width: 280.0,
      height: 45.0,
      child: OutlinedButton(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.warning,
          side: BorderSide(color: AppColors.warning100),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        onPressed: isLoading ? null : () {
          Navigator.push(
            context,
            MaterialPageRoute(builder: (context) => ManualPage()),
          );
        },
        child: Text(
          'ทำรายการฉุกเฉิน',
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.w500,
          ),
        ),
      ),
    );
  }

  String loginAlert = '';
  Widget myAlert() {
    if (loginAlert == '') {
      return SizedBox();
    } else {
      return Container(
        width: 280.0,
        margin: EdgeInsets.only(top: 16),
        padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          color: AppColors.error100,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppColors.error),
        ),
        child: Row(
          children: [
            Icon(
              Icons.error_outline,
              color: AppColors.error,
              size: 16,
            ),
            SizedBox(width: 8),
            Expanded(
              child: Text(
                loginAlert,
                style: AppTypography.bodySmall.copyWith(
                  color: AppColors.error,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ),
          ],
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: SingleChildScrollView(
          child: Container(
            height: MediaQuery.of(context).size.height - MediaQuery.of(context).padding.top,
            child: Center(
              child: Form(
                key: _formKey,
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: <Widget>[
                    SizedBox(height: 40),
                    myLogo(),
                    SizedBox(height: 24),
                    myProgramName(),
                    SizedBox(height: 40),
                    myInputUserName(),
                    SizedBox(height: 16),
                    myInputPassWord(),
                    myAlert(),
                    SizedBox(height: 24),
                    myButtonLogin(),
                    SizedBox(height: 12),
                    myButtonClear(),
                    SizedBox(height: 12),
                    myButtonManualPage(),
                    SizedBox(height: 32),
                    Container(
                      padding: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(20),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.grey.withOpacity(0.1),
                            blurRadius: 4,
                            offset: Offset(0, 2),
                          ),
                        ],
                      ),
                      child: Text(
                        'เวอร์ชั่น 2.0',
                        style: AppTypography.caption.copyWith(
                          color: AppColors.textTertiary,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                    SizedBox(height: 20),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}