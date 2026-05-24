@extends('layouts.app')

@section('title', 'แก้ไขบทบาท - TES Group')

@section('content')
<div class="p-6 max-w-5xl">
    <div class="tes-page-header mb-8">
        <a href="{{ route('roles.index') }}" class="text-sm text-blue-600 hover:text-blue-800"><i class="fas fa-arrow-left mr-1"></i>กลับรายการ</a>
        <h2 class="text-2xl font-bold text-gray-900 mb-2 mt-2">แก้ไขบทบาท: {{ $role->name }}</h2>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800 text-sm">
            <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('roles.update', $role) }}" method="POST" class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        @csrf
            @include('partials.form-return-to')
        @method('PUT')
        @include('roles._form', ['role' => $role])
        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('roles.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">ยกเลิก</a>
            <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 text-white hover:bg-primary-700">บันทึก</button>
        </div>
    </form>
</div>
@endsection
