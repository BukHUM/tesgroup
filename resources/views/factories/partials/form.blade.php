@props([
    'factory' => null,
    'parentZones',
    'formAction',
    'formMethod' => 'POST',
    'cancelUrl',
    'submitLabel' => 'บันทึกข้อมูล',
])

@php
    extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
    $isEdit = $factory !== null;
    $nameValue = old('full_name', $factory?->full_name ?: $factory?->shot_name ?: '');
@endphp

<form id="factory-form" action="{{ $formAction }}" method="POST">
    @csrf
    @if($formMethod !== 'POST')
        @method($formMethod)
    @endif
    @include('partials.form-return-to', ['fallback' => $cancelUrl])
    <input type="hidden" name="shot_name" id="shot_name" value="{{ old('shot_name', $factory?->shot_name ?? '') }}">

    <div class="grid grid-cols-1 gap-6 pb-24 lg:grid-cols-12 lg:pb-0">
        <div class="space-y-6 lg:col-span-8">
            <x-transaction-show-section title="ข้อมูลพื้นฐาน" icon="fa-industry" tone="blue">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <x-transaction-form-field label="ชื่อโรงกำจัด" icon="fa-building" :required="true" for="full_name" :col-span="true">
                        <input type="text"
                               id="full_name"
                               name="full_name"
                               value="{{ $nameValue }}"
                               required
                               placeholder="ชื่อโรงกำจัดมูลฝอย"
                               class="{{ $fc }} @error('full_name') border-red-500 @enderror @error('shot_name') border-red-500 @enderror">
                        @error('full_name')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                        @error('shot_name')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    </x-transaction-form-field>

                    <x-transaction-form-field label="รหัสโรงงาน" icon="fa-hashtag" for="factory_code">
                        <input type="text"
                               id="factory_code"
                               name="factory_code"
                               value="{{ old('factory_code', $factory?->factory_code ?? '') }}"
                               maxlength="10"
                               placeholder="เช่น FAC001"
                               class="{{ $fc }} font-mono @error('factory_code') border-red-500 @enderror">
                        @error('factory_code')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    </x-transaction-form-field>

                    @if($isEdit)
                        <x-transaction-form-field label="สถานะ" icon="fa-toggle-on" :required="true" for="inactive">
                            <select id="inactive" name="inactive" required class="{{ $fc }} @error('inactive') border-red-500 @enderror">
                                <option value="0" {{ (string) old('inactive', $factory?->inactive ?? 0) === '0' ? 'selected' : '' }}>ใช้งาน</option>
                                <option value="1" {{ (string) old('inactive', $factory?->inactive ?? 0) === '1' ? 'selected' : '' }}>หยุดใช้งาน</option>
                            </select>
                            @error('inactive')
                                <p class="{{ $fe }}">{{ $message }}</p>
                            @enderror
                        </x-transaction-form-field>
                    @endif

                    @if(\App\Support\SchemaCache::hasColumn('tb_factory', 'can_receive_transfer'))
                        <x-transaction-form-field label="บทบาทสถานที่" icon="fa-sitemap" :col-span="true">
                            <div class="flex flex-col gap-2 text-sm text-ink-800">
                                <label class="inline-flex items-center gap-2">
                                    <input type="hidden" name="can_dispose" value="0">
                                    <input type="checkbox" name="can_dispose" value="1" class="rounded border-zinc-300"
                                           @checked((string) old('can_dispose', $factory?->can_dispose ?? true) === '1' || old('can_dispose', $factory?->can_dispose ?? true) === true)>
                                    โรงกำจัดปลายทาง (รับกำจัดได้)
                                </label>
                                <label class="inline-flex items-center gap-2">
                                    <input type="hidden" name="can_receive_transfer" value="0">
                                    <input type="checkbox" name="can_receive_transfer" value="1" class="rounded border-zinc-300"
                                           @checked((string) old('can_receive_transfer', $factory?->can_receive_transfer ?? false) === '1' || old('can_receive_transfer', $factory?->can_receive_transfer ?? false) === true)>
                                    ศูนย์พัก / ขนถ่าย
                                </label>
                            </div>
                        </x-transaction-form-field>
                    @endif

                    <x-transaction-form-field label="เบอร์โทรศัพท์" icon="fa-phone" for="phone">
                        <input type="text"
                               id="phone"
                               name="phone"
                               value="{{ old('phone', $factory?->phone ?? '') }}"
                               maxlength="100"
                               placeholder="เช่น 02-123-4567"
                               class="{{ $fc }} @error('phone') border-red-500 @enderror">
                        @error('phone')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    </x-transaction-form-field>

                    <x-transaction-form-field label="เบอร์แฟกซ์" icon="fa-fax" for="fax">
                        <input type="text"
                               id="fax"
                               name="fax"
                               value="{{ old('fax', $factory?->fax ?? '') }}"
                               maxlength="100"
                               placeholder="เช่น 02-123-4568"
                               class="{{ $fc }} @error('fax') border-red-500 @enderror">
                        @error('fax')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    </x-transaction-form-field>

                    <x-transaction-form-field label="ที่อยู่" icon="fa-map-marker-alt" for="address" :col-span="true">
                        <textarea id="address"
                                  name="address"
                                  rows="3"
                                  placeholder="ที่อยู่โรงกำจัด — จะเติมอัตโนมัติเมื่อเลือกพิกัดจากแผนที่ (ถ้ายังไม่มี)"
                                  class="{{ $fc }} @error('address') border-red-500 @enderror">{{ old('address', $factory?->address ?? '') }}</textarea>
                        @error('address')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    </x-transaction-form-field>
                </div>
            </x-transaction-show-section>

            <x-transaction-show-section title="ภูมิภาคและเขตพื้นที่" icon="fa-route" tone="amber">
                @include('factories.partials.form-region-fields', [
                    'parentZones' => $parentZones,
                    'selectedRegionIds' => $factory?->regions?->pluck('id')->all() ?? [],
                ])
            </x-transaction-show-section>

            <x-transaction-show-section title="หมายเหตุ" icon="fa-sticky-note" tone="indigo">
                <label for="note" class="sr-only">หมายเหตุ</label>
                <textarea id="note"
                          name="note"
                          rows="3"
                          placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)"
                          class="{{ $fc }} @error('note') border-red-500 @enderror">{{ old('note', $factory?->note ?? '') }}</textarea>
                @error('note')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            </x-transaction-show-section>
        </div>

        <div class="lg:col-span-4">
            <div class="space-y-4 lg:sticky lg:top-6">
                <x-transaction-show-section title="พิกัดสถานที่" icon="fa-map-marker-alt" tone="emerald">
                    @include('factories.partials.form-location-fields', compact('fc', 'fl', 'fh', 'fe', 'factory'))
                </x-transaction-show-section>

                @include('transactions.partials.create-form-actions', [
                    'cancelUrl' => $cancelUrl,
                    'formId' => 'factory-form',
                    'submitLabel' => $submitLabel,
                    'cancelLabel' => 'ยกเลิก',
                    'layout' => 'sidebar',
                ])
            </div>
        </div>
    </div>

    @include('transactions.partials.create-form-actions', [
        'cancelUrl' => $cancelUrl,
        'formId' => 'factory-form',
        'submitLabel' => $submitLabel,
        'cancelLabel' => 'ยกเลิก',
        'layout' => 'mobile-bar',
    ])
</form>
