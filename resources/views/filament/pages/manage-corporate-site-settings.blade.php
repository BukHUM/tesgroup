<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        {{-- sticky top-0: เลื่อนใน <main> ที่อยู่ใต้ topbar แล้ว จึงไม่ทับ navbar --}}
        <div class="corp-cms-settings-tabbar sticky top-0 z-10 -mx-4 mb-2 flex items-center gap-3 border-b border-gray-200 bg-white px-4 py-2.5 dark:border-white/10 dark:bg-gray-950 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <nav class="flex min-w-0 flex-1 items-center gap-1 overflow-x-auto" aria-label="กลุ่มการตั้งค่า" role="tablist">
                @foreach (\App\Filament\Pages\ManageCorporateSiteSettings::TABS as $key => $tab)
                    <button
                        type="button"
                        role="tab"
                        wire:click="setActiveTab('{{ $key }}')"
                        wire:key="corp-tab-{{ $key }}"
                        aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                        @class([
                            'inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold transition',
                            'bg-primary-50 text-primary-600 ring-1 ring-inset ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-400' => $activeTab === $key,
                            'text-gray-500 hover:bg-gray-50 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-200' => $activeTab !== $key,
                        ])
                    >
                        <x-filament::icon :icon="$tab['icon']" class="h-5 w-5" />
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </nav>

            <div class="shrink-0">
                <x-filament::button type="submit" icon="heroicon-o-check" size="sm">
                    บันทึก
                </x-filament::button>
            </div>
        </div>

        {{ $this->form }}
    </form>
</x-filament-panels::page>
