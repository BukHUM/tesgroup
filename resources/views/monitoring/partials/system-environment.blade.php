<div id="environment" class="mb-8 scroll-mt-6">
    <div class="mb-6">
        @include('monitoring.partials.deploy-source', ['deployInfo' => $systemInfo['deploy'] ?? []])
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-4">
                <i class="fas fa-code mr-2 text-blue-600"></i>PHP &amp; Laravel
            </h4>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">PHP</dt>
                    <dd class="font-medium text-green-700">{{ $systemInfo['php_version'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Laravel</dt>
                    <dd class="font-medium text-green-700">{{ $systemInfo['laravel_version'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Server</dt>
                    <dd class="font-medium text-right">{{ $systemInfo['server_software'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">OS</dt>
                    <dd class="font-medium">{{ $systemInfo['server_os'] }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-4">
                <i class="fas fa-cog mr-2 text-purple-600"></i>การตั้งค่าแอป
            </h4>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Environment</dt>
                    <dd>
                        <span class="font-medium px-2 py-0.5 rounded-full text-xs {{ $systemInfo['app_env'] === 'production' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                            {{ $systemInfo['app_env'] }}
                        </span>
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Debug</dt>
                    <dd>
                        <span class="font-medium px-2 py-0.5 rounded-full text-xs {{ $systemInfo['app_debug'] ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                            {{ $systemInfo['app_debug'] ? 'เปิด' : 'ปิด' }}
                        </span>
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Timezone</dt>
                    <dd class="font-medium">{{ $systemInfo['timezone'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Locale</dt>
                    <dd class="font-medium">{{ $systemInfo['locale'] }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-4">
                <i class="fas fa-database mr-2 text-green-600"></i>ฐานข้อมูล &amp; Queue
            </h4>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">DB Driver</dt>
                    <dd class="font-medium">{{ $systemInfo['database_driver'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">DB Version</dt>
                    <dd class="font-medium text-right">{{ $systemInfo['database_version'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Cache</dt>
                    <dd class="font-medium">{{ $systemInfo['cache_driver'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Session / Queue</dt>
                    <dd class="font-medium text-right">{{ $systemInfo['session_driver'] }} / {{ $systemInfo['queue_driver'] }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-4">
                <i class="fas fa-sliders-h mr-2 text-gray-600"></i>ขีดจำกัด PHP
            </h4>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="text-center p-3 bg-gray-50 rounded-lg">
                    <div class="text-xs text-gray-500 mb-1">Max execution</div>
                    <div class="font-semibold text-gray-900">{{ $systemInfo['max_execution_time'] }}s</div>
                </div>
                <div class="text-center p-3 bg-gray-50 rounded-lg">
                    <div class="text-xs text-gray-500 mb-1">Upload max</div>
                    <div class="font-semibold text-gray-900">{{ $systemInfo['upload_max_filesize'] }}</div>
                </div>
                <div class="text-center p-3 bg-gray-50 rounded-lg">
                    <div class="text-xs text-gray-500 mb-1">Post max</div>
                    <div class="font-semibold text-gray-900">{{ $systemInfo['post_max_size'] }}</div>
                </div>
                <div class="text-center p-3 bg-gray-50 rounded-lg">
                    <div class="text-xs text-gray-500 mb-1">Memory limit</div>
                    <div class="font-semibold text-gray-900">{{ $systemInfo['memory_limit'] }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
