<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ChecksCmsWebPermission;
use App\Filament\Resources\ContactLeadResource\Pages;
use App\Models\Corporate\ContactLead;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContactLeadResource extends Resource
{
    use ChecksCmsWebPermission;

    protected static ?string $model = ContactLead::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationGroup = 'ติดต่อจากเว็บ';

    protected static ?string $navigationLabel = 'ใบติดต่อ / ใบเสนอราคา';

    protected static ?string $modelLabel = 'ใบติดต่อ';

    protected static ?string $pluralModelLabel = 'ใบติดต่อ';

    protected static ?int $navigationSort = 1;

    protected static function cmsPermission(): string
    {
        return 'cms_leads';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('corporate_contact_leads')) {
                return null;
            }

            $count = ContactLead::query()->whereNull('read_at')->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('ชื่อ')->disabled(),
            Forms\Components\TextInput::make('organization')->label('องค์กร')->disabled(),
            Forms\Components\TextInput::make('email')->label('อีเมล')->disabled(),
            Forms\Components\TextInput::make('phone')->label('โทรศัพท์')->disabled(),
            Forms\Components\Textarea::make('message')->label('ข้อความ')->disabled()->rows(6)->columnSpanFull(),
            Forms\Components\TextInput::make('ip')->label('IP')->disabled(),
            Forms\Components\DateTimePicker::make('read_at')->label('อ่านเมื่อ')->disabled(),
            Forms\Components\DateTimePicker::make('created_at')->label('ส่งเมื่อ')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('เมื่อ')->dateTime('d/m/Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('ชื่อ')->searchable(),
                Tables\Columns\TextColumn::make('organization')->label('องค์กร')->toggleable()->searchable(),
                Tables\Columns\TextColumn::make('email')->label('อีเมล')->searchable(),
                Tables\Columns\TextColumn::make('phone')->label('โทร')->toggleable(),
                Tables\Columns\IconColumn::make('read_at')->label('อ่านแล้ว')
                    ->boolean()
                    ->getStateUsing(fn (ContactLead $record) => $record->read_at !== null),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('read_at')
                    ->label('สถานะอ่าน')
                    ->nullable()
                    ->trueLabel('อ่านแล้ว')
                    ->falseLabel('ยังไม่อ่าน')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('read_at'),
                        false: fn ($query) => $query->whereNull('read_at'),
                        blank: fn ($query) => $query,
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('ดู')
                    ->after(function (ContactLead $record) {
                        $record->markRead();
                    }),
                Tables\Actions\Action::make('markRead')
                    ->label('ทำเครื่องหมายว่าอ่านแล้ว')
                    ->icon('heroicon-o-check')
                    ->visible(fn (ContactLead $record) => $record->read_at === null)
                    ->action(function (ContactLead $record) {
                        $record->markRead();
                        Notification::make()->title('ทำเครื่องหมายว่าอ่านแล้ว')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make()->label('ลบ'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markReadBulk')
                        ->label('ทำเครื่องหมายว่าอ่านแล้ว')
                        ->icon('heroicon-o-check')
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                $record->markRead();
                            }
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageContactLeads::route('/'),
        ];
    }
}
