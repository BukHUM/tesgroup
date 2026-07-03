@php
    $requiresRoutes = $requiresWorkRoutes ?? false;
@endphp

@component('users.partials.form-section', [
    'id' => 'section-field-operations',
    'title' => 'การปฏิบัติงานภาคสนาม',
    'icon' => 'fas fa-truck-fast',
    'accent' => 'amber',
])
    <p class="mb-3 text-xs leading-relaxed text-gray-600">
        สำหรับพนักงานเก็บขน/ขับรถ — กำหนดสายงานและโรงกำจัดจุดเช็คอินเริ่มงานในแอปมือถือ
    </p>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="rounded-lg border border-indigo-200/70 bg-indigo-50/50 p-3 ring-1 ring-indigo-100/50">
            @include('users.partials.work-route-fields', [
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => $selectedRouteZoneIds,
                'requiresWorkRoutes' => $requiresRoutes,
                'canChangeWorkRoutes' => $canChangeWorkRoutes ?? true,
                'fc' => $fc,
                'fe' => $fe,
                'embedded' => true,
            ])
        </div>
        <div class="rounded-lg border border-emerald-200/70 bg-emerald-50/50 p-3 ring-1 ring-emerald-100/50">
            @include('users.partials.factory-assignment-fields', [
                'factories' => $factories,
                'selectedFactoryIds' => $selectedFactoryIds,
                'requiresWorkRoutes' => $requiresRoutes,
                'canChangeWorkRoutes' => $canChangeWorkRoutes ?? true,
                'fc' => $fc,
                'fe' => $fe,
                'embedded' => true,
            ])
        </div>
    </div>

    @include('users.partials.mobile-field-policy-fields', [
        'user' => $user ?? null,
        'isCreate' => $isCreate ?? false,
        'fc' => $fc,
        'fl' => $fl ?? null,
        'fh' => $fh ?? null,
    ])
@endcomponent
