{{--
    Authenticated app shell (production parity with layouts.app).
    <x-layouts.app title="ตั้งค่าแอปมือถือ"> … </x-layouts.app>
--}}
@props(['title' => null])

@include('layouts.partials.authenticated-shell', [
    'title' => $title ?: 'TES Group',
    'content' => $slot,
])
