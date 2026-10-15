<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TES Group')</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;600;700&family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @stack('styles')
</head>
<body class="font-prompt tes-app bg-gray-50">
    @yield('content')
    <x-csp-script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" />
    @include('partials.flash-swal')
    @stack('scripts')
    <x-csp-script>
    document.addEventListener('click', function (event) {
        const closeEl = event.target.closest('[data-tes-embed-close]');
        if (!closeEl) {
            return;
        }
        event.preventDefault();
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'tes-tx-form-close' }, '*');
        }
    });
    </x-csp-script>
</body>
</html>
