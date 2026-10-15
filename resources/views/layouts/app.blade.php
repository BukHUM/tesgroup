{{--
    Legacy @extends adapter — same shell as <x-layouts.app>.
    Child views keep @section('title') / @section('content') / @push.
--}}
@include('layouts.partials.authenticated-shell', [
    'title' => trim($__env->yieldContent('title')) ?: 'TES Group',
    'content' => $__env->yieldContent('content'),
])
