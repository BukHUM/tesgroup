<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ไม่มีสิทธิ์เข้าใช้งาน - TES Group</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="font-prompt login-bg-tes min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full login-card-tes rounded-xl p-8 text-center">
        <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" class="h-16 w-auto mx-auto mb-6 object-contain">
        <div class="text-4xl text-amber-500 mb-4"><i class="fas fa-lock"></i></div>
        <h1 class="text-xl font-bold text-gray-900 mb-2">ไม่มีสิทธิ์เข้าใช้งาน</h1>
        <p class="text-gray-600 mb-6">บัญชีของคุณไม่มีสิทธิ์เข้าถึงหน้านี้ กรุณาติดต่อผู้ดูแลระบบเพื่อปรับบทบาท (Role)</p>
        <a href="{{ auth()->check() ? auth()->user()->defaultWebHome() : route('login') }}" class="inline-block px-6 py-3 tes-btn-primary text-white rounded-lg">ไปหน้าแรกของคุณ</a>
    </div>
</body>
</html>
