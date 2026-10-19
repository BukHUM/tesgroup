<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันตัวตนสองขั้นตอน - TES Group</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="font-prompt login-bg-tes flex min-h-screen items-center justify-center p-4">
    <div class="slide-in mx-auto w-full max-w-md">
        <div class="login-card-tes rounded-2xl p-8">
            <div class="mb-6 text-center">
                <h1 class="text-xl font-semibold text-gray-900">ยืนยันตัวตนสองขั้นตอน</h1>
                <p class="mt-2 text-sm text-gray-600">กรอกรหัส 6 หลักจากแอป Authenticator หรือรหัสกู้คืน</p>
            </div>

            <form method="POST" action="{{ route('mfa.challenge.verify') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="code" class="mb-2 block text-sm font-medium text-gray-700">รหัสจากแอป</label>
                    <input type="text" name="code" id="code" inputmode="numeric" autocomplete="one-time-code"
                           class="input-field-tes w-full rounded-lg px-4 py-2.5 text-base focus:outline-none @error('code') border-red-500 @enderror"
                           placeholder="000000 หรือ ABCD-EFGH" required autofocus>
                    @error('code')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-700">
                    ยืนยันแล้วเข้าสู่ระบบ
                </button>
            </form>

            <p class="mt-6 text-center text-sm">
                <a href="{{ route('login') }}" class="text-primary-600 hover:underline">กลับไปหน้าเข้าสู่ระบบ</a>
            </p>
        </div>
    </div>
</body>
</html>
