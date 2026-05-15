<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ไม่มีสิทธิ์เข้าใช้งาน</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white rounded-xl shadow-lg border border-gray-200 p-8 text-center">
        <div class="text-5xl text-amber-500 mb-4"><i class="fas fa-lock"></i></div>
        <h1 class="text-xl font-bold text-gray-900 mb-2">ไม่มีสิทธิ์เข้าใช้งาน</h1>
        <p class="text-gray-600 mb-6">บัญชีของคุณไม่มีสิทธิ์เข้าถึงหน้านี้ กรุณาติดต่อผู้ดูแลระบบเพื่อปรับบทบาท (Role)</p>
        <a href="{{ auth()->check() ? auth()->user()->defaultWebHome() : route('login') }}" class="inline-block px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900">ไปหน้าแรกของคุณ</a>
    </div>
</body>
</html>
