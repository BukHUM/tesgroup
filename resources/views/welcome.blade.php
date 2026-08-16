<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - TES Group</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml" sizes="any">
    <link rel="apple-touch-icon" href="/favicon.svg?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="font-prompt login-bg-tes min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md mx-auto slide-in">
        <div class="login-card-tes rounded-2xl p-8">
            <div class="text-center mb-8">
                <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" class="h-20 w-auto object-contain mx-auto mb-4">
                <p class="text-xs font-light tracking-widest uppercase text-gray-500 mb-1">Energy for Environment</p>
                <p class="text-gray-600 text-sm">Waste Transportation Management System</p>
            </div>

            <form class="space-y-5" id="loginForm" method="POST" action="{{ route('login') }}">
                @csrf

                <div
                    id="loginMessages"
                    data-success="{{ session('success') }}"
                    data-error="{{ session('error') }}"
                    data-errors='@json($errors->all())'
                    class="hidden"
                    aria-hidden="true"
                ></div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-primary-600"></i>
                        รหัสพนักงาน หรือ อีเมล
                    </label>
                    <input type="text"
                           id="email"
                           name="email"
                           class="w-full px-4 py-2.5 input-field-tes rounded-lg text-base focus:outline-none @error('email') border-red-500 @enderror"
                           placeholder="กรอกรหัสพนักงาน หรือ อีเมล"
                           value="{{ old('email') }}"
                           autocomplete="username"
                           autocapitalize="none"
                           spellcheck="false"
                           required>
                    @error('email')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-primary-600"></i>
                        รหัสผ่าน
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="password"
                               name="password"
                               class="w-full px-4 py-2.5 input-field-tes rounded-lg text-base focus:outline-none pr-12 @error('password') border-red-500 @enderror"
                               placeholder="ใส่รหัสผ่าน"
                               autocomplete="current-password"
                               required>
                        <button type="button"
                                id="togglePassword"
                                aria-label="แสดง/ซ่อนรหัสผ่าน"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye text-lg" id="passwordIcon"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between gap-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox"
                               id="remember"
                               name="remember"
                               class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded"
                               {{ old('remember') ? 'checked' : '' }}>
                        <span class="text-sm text-gray-700">จดจำการเข้าสู่ระบบ</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="text-sm font-medium text-primary-600 hover:text-primary-700 whitespace-nowrap">
                            ลืมรหัสผ่าน?
                        </a>
                    @endif
                </div>

                <button type="submit"
                        id="loginSubmitBtn"
                        class="w-full btn-login-tes text-white py-3 px-6 rounded-lg font-semibold text-base focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    เข้าสู่ระบบ
                </button>
            </form>
        </div>

        <p class="text-center mt-6 text-sm text-gray-500">
            เวอร์ชัน {{ config('app.version', '1.0.2') }} ({{ config('app.build', '4') }}) &copy; {{ now()->year }} TES Group. All rights reserved.
        </p>
    </div>

    <div id="successToast" class="fixed top-4 right-4 bg-green-600 text-white px-5 py-3 rounded-lg shadow-lg hidden z-50">
        <div class="flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            <span id="successMessage">เข้าสู่ระบบสำเร็จ</span>
        </div>
    </div>

    <div id="errorToast" class="fixed top-4 right-4 bg-red-600 text-white px-5 py-3 rounded-lg shadow-lg hidden z-50">
        <div class="flex items-center gap-2">
            <i class="fas fa-exclamation-triangle"></i>
            <span id="errorMessage">รหัสพนักงานหรือรหัสผ่านไม่ถูกต้อง</span>
        </div>
    </div>
</body>
</html>
