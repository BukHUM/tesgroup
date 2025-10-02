<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - TES Group</title>
    
    <!-- Preload critical resources -->
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" as="style">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- Styles / Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Font Awesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Critical CSS - Inline for faster loading */
        .login-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        
        .input-field {
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            border: 2px solid #e5e7eb;
            background: #ffffff;
        }
        
        .input-field:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .slide-in {
            animation: slideIn 0.6s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Optimized animations - reduced complexity */
        .floating-animation {
            animation: float 4s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-6px); }
        }
        
        .pulse-animation {
            animation: pulse 3s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }
        
        /* Mobile optimizations */
        @media (max-width: 768px) {
            .login-card {
                margin: 1rem;
                padding: 1.5rem;
            }
            
            .floating-animation {
                animation: none;
            }
            
            .input-field {
                font-size: 16px; /* Prevent zoom on iOS */
            }
        }
        
        /* Performance optimizations */
        * {
            will-change: auto;
        }
        
        .btn-login:hover,
        .input-field:focus {
            will-change: transform, box-shadow;
        }
    </style>
    </head>
<body class="font-prompt login-bg min-h-screen flex items-center justify-center p-4">
    <!-- Optimized Background Pattern -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-white bg-opacity-10 rounded-full floating-animation"></div>
        <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-white bg-opacity-10 rounded-full floating-animation" style="animation-delay: 1s;"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-60 h-60 bg-white bg-opacity-5 rounded-full pulse-animation"></div>
    </div>

    <!-- Login Container -->
    <div class="w-full max-w-md mx-auto relative z-10 slide-in">
        <!-- Login Form -->
        <div class="login-card rounded-3xl shadow-2xl p-8">
            <!-- Logo Section -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center mb-6 floating-animation">
                    <i class="fas fa-recycle text-blue-600" style="font-size: 120px;"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-3">TES Group</h1>
                <p class="text-gray-600 text-base">Waste Transportation Management System</p>
                
            </div>

            <form class="space-y-6" id="loginForm" method="POST" action="{{ route('login') }}">
                @csrf
                
                <!-- Email/Username Field -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-user mr-2 text-blue-600"></i>
                        อีเมล หรือ ชื่อผู้ใช้
                    </label>
                    <input type="text" 
                           id="email" 
                           name="email"
                           class="w-full px-4 py-2 input-field rounded-xl text-lg focus:outline-none @error('email') border-red-500 @enderror"
                           placeholder="กรอกอีเมล หรือ ชื่อผู้ใช้"
                           value="{{ old('email') }}"
                           required>
                    @error('email')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-lock mr-2 text-blue-600"></i>
                        รหัสผ่าน
                    </label>
                    <div class="relative">
                        <input type="password" 
                               id="password" 
                               name="password"
                               class="w-full px-4 py-2 input-field rounded-xl text-lg focus:outline-none pr-14 @error('password') border-red-500 @enderror"
                               placeholder="ใส่รหัสผ่าน"
                               required>
                        <button type="button" 
                                id="togglePassword"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600 transition-colors">
                            <i class="fas fa-eye text-xl" id="passwordIcon"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input type="checkbox" 
                               id="remember" 
                               name="remember"
                               class="h-5 w-5 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                               {{ old('remember') ? 'checked' : '' }}>
                        <label for="remember" class="ml-3 block text-sm font-medium text-gray-700">
                            จดจำการเข้าสู่ระบบ
                        </label>
                    </div>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-sm font-medium text-blue-600 hover:text-blue-500 transition-colors">
                            ลืมรหัสผ่าน?
                        </a>
            @endif
                </div>

                <!-- Login Button -->
                <button type="submit" 
                        class="w-full btn-login text-white py-4 px-6 rounded-xl font-semibold text-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:ring-offset-1">
                    <i class="fas fa-rocket mr-3"></i>
                    เข้าสู่ระบบ
                </button>
            </form>
        </div>

        <!-- Footer -->
        <div class="text-center mt-8">
            <p class="text-white text-opacity-90 text-sm font-medium">
                เวอร์ชั่น 1.0.0 © 2025 TES Group. All rights reserved.
            </p>
        </div>
                </div>

    <!-- Success Toast -->
    <div id="successToast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-4 rounded-xl shadow-lg hidden z-50">
        <div class="flex items-center space-x-3">
            <i class="fas fa-check-circle"></i>
            <span id="successMessage">เข้าสู่ระบบสำเร็จ</span>
        </div>
    </div>

    <!-- Error Toast -->
    <div id="errorToast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-4 rounded-xl shadow-lg hidden z-50">
        <div class="flex items-center space-x-3">
            <i class="fas fa-exclamation-triangle"></i>
            <span id="errorMessage">ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง</span>
        </div>
    </div>

    <script>
        // Optimized JavaScript - Reduced DOM queries and improved performance
        (function() {
            'use strict';
            
            // Cache DOM elements
            const elements = {
                togglePassword: document.getElementById('togglePassword'),
                passwordInput: document.getElementById('password'),
                passwordIcon: document.getElementById('passwordIcon'),
                loginForm: document.getElementById('loginForm'),
                errorToast: document.getElementById('errorToast'),
                errorMessage: document.getElementById('errorMessage'),
                successToast: document.getElementById('successToast'),
                successMessage: document.getElementById('successMessage')
            };

            // Password Toggle - Optimized
            if (elements.togglePassword) {
                elements.togglePassword.addEventListener('click', function() {
                    const isPassword = elements.passwordInput.type === 'password';
                    elements.passwordInput.type = isPassword ? 'text' : 'password';
                    
                    // Use classList.toggle for better performance
                    elements.passwordIcon.classList.toggle('fa-eye', !isPassword);
                    elements.passwordIcon.classList.toggle('fa-eye-slash', isPassword);
                });
            }

            // Login Form Handler - Optimized
            if (elements.loginForm) {
                elements.loginForm.addEventListener('submit', function(e) {
                    // Hide any existing error
                    elements.errorToast?.classList.add('hidden');
                    
                    // Show loading state
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-3"></i>กำลังเข้าสู่ระบบ...';
                        submitBtn.disabled = true;
                        
                        // Reset button after 3 seconds if no response
                        setTimeout(() => {
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        }, 3000);
                    }
                });
            }

            // Toast Functions - Optimized
            function showToast(toastElement, messageElement, message, duration = 3000) {
                if (toastElement && messageElement) {
                    messageElement.textContent = message;
                    toastElement.classList.remove('hidden');
                    
                    setTimeout(() => {
                        toastElement.classList.add('hidden');
                    }, duration);
                }
            }

            function showSuccess(message) {
                showToast(elements.successToast, elements.successMessage, message, 3000);
            }

            function showError(message) {
                showToast(elements.errorToast, elements.errorMessage, message, 5000);
            }

            // Laravel Session Messages
            @if(session('success'))
                showSuccess('{{ session('success') }}');
            @endif

            @if(session('error'))
                showError('{{ session('error') }}');
            @endif

            @if($errors->any())
                @foreach($errors->all() as $error)
                    showError('{{ $error }}');
                @endforeach
            @endif

            // Optimized Input Effects - Use passive listeners
            document.addEventListener('DOMContentLoaded', function() {
                const inputs = document.querySelectorAll('input[type="text"], input[type="password"]');
                
                inputs.forEach(input => {
                    input.addEventListener('focus', function() {
                        this.parentElement.style.transform = 'scale(1.02)';
                    }, { passive: true });
                    
                    input.addEventListener('blur', function() {
                        this.parentElement.style.transform = 'scale(1)';
                    }, { passive: true });
                });
            });
        })();
    </script>
    </body>
</html>
