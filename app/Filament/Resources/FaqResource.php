<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ChecksCmsWebPermission;
use App\Filament\Resources\FaqResource\Pages;
use App\Models\Corporate\Faq;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FaqResource extends Resource
{
    use ChecksCmsWebPermission;

    protected static ?string $model = Faq::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'เนื้อหาเว็บไซต์';

    protected static ?string $navigationLabel = 'คำถามที่พบบ่อย';

    protected static ?string $modelLabel = 'FAQ';

    protected static ?string $pluralModelLabel = 'FAQ';

    protected static ?int $navigationSort = 2;

    protected static function cmsPermission(): string
    {
        return 'cms_faq';
    }

    public static function form(Form $form): Form
    {
        $canPublish = static::userCanPublish();

        return $form->schema([
            Forms\Components\TextInput::make('question')->label('คำถาม')->required()->maxLength(255),
            Forms\Components\Textarea::make('answer')->label('คำตอบ')->required()->rows(4),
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
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('question')->label('คำถาม')->searchable()->wrap(),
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
            'index' => Pages\ManageFaqs::route('/'),
        ];
    }
}
