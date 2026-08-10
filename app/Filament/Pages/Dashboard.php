<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'แดชบอร์ด';

    protected static ?string $title = 'ภาพรวม Corporate CMS';

    protected static ?int $navigationSort = -10;
}
