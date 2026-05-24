@extends('layouts.app')

@section('title', 'แก้ไข QR Code - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไข QR Code</h2>
                <p class="text-gray-600">แก้ไขข้อมูล QR Code</p>
            </div>
            <a href="{{ route('qr-codes.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Edit QR Code Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6">
            <div class="text-center">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">แก้ไข QR Code ID: {{ $id }}</h3>
                <p class="text-gray-600">ฟอร์มแก้ไข QR Code จะแสดงที่นี่</p>
            </div>
        </div>
    </div>
</div>
@endsection