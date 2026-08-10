<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ChecksCmsWebPermission;
use App\Filament\Resources\PartnerResource\Pages;
use App\Models\Corporate\Partner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PartnerResource extends Resource
{
    use ChecksCmsWebPermission;

    protected static ?string $model = Partner::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'เนื้อหาเว็บไซต์';

    protected static ?string $navigationLabel = 'พันธมิตร';

    protected static ?string $modelLabel = 'พันธมิตร';

    protected static ?string $pluralModelLabel = 'พันธมิตร';

    protected static ?int $navigationSort = 3;

    protected static function cmsPermission(): string
    {
        return 'cms_partners';
    }

    public static function form(Form $form): Form
    {
        $canPublish = static::userCanPublish();

        return $form->schema([
            Forms\Components\TextInput::make('name')->label('ชื่อ')->required()->maxLength(255),
            Forms\Components\FileUpload::make('logo_path')
                ->label('โลโก้')
                ->image()
                ->directory('corporate/partners')
                ->disk('public')
                ->imageEditor(),
            Forms\Components\TextInput::make('url')->label('ลิงก์')->url()->maxLength(255),
            Forms\Components\TextInput::make('sort_order')->label('ลำดับ')->numeric()->default(0),
            Forms\Components\Toggle::make('is_published')
                ->label('เผยแพร่บนเว็บ')
                ->default(true)
                ->disabled(! $canPublish)
                ->helperText($canPublish ? null : 'ต้องการสิทธิ์ cms_publish เพื่อเปิดเผยแพร่'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo_path')->label('โลโก้')->disk('public'),
                Tables\Columns\TextColumn::make('name')->label('ชื่อ')->searchable(),
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\IconColumn::make('is_published')->label('เผยแพร่')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('อัปเดต')->since()->toggleable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePartners::route('/'),
        ];
    }
}
