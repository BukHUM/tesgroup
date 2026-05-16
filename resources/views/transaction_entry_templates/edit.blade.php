@extends('layouts.app')

@section('title', 'แก้ไขเทมเพลต - TES Group')

@section('content')
<div class="p-6 max-w-3xl mx-auto">
    <div class="mb-8 flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขเทมเพลต</h2>
            <p class="text-gray-600">{{ $template->label }}</p>
        </div>
        <a href="{{ route('transaction-entry-templates.index', ['type' => $template->template_type]) }}" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-arrow-left mr-1"></i>กลับ</a>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="POST" action="{{ route('transaction-entry-templates.update', $template) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('transaction_entry_templates._form', ['template' => $template, 'types' => $types])
            <div class="flex justify-end gap-3">
                <a href="{{ route('transaction-entry-templates.index', ['type' => $template->template_type]) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">ยกเลิก</a>
                <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">บันทึก</button>
            </div>
        </form>
    </div>
</div>
@endsection
