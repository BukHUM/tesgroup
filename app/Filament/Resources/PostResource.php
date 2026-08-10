<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\ChecksCmsWebPermission;
use App\Filament\Resources\PostResource\Pages;
use App\Models\Corporate\Post;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PostResource extends Resource
{
    use ChecksCmsWebPermission;

    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'เนื้อหาเว็บไซต์';

    protected static ?string $navigationLabel = 'ข่าวสาร';

    protected static ?string $modelLabel = 'ข่าว';

    protected static ?string $pluralModelLabel = 'ข่าวสาร';

    protected static ?int $navigationSort = 1;

    protected static function cmsPermission(): string
    {
        return 'cms_news';
    }

    public static function form(Form $form): Form
    {
        $canPublish = static::userCanPublish();

        return $form->schema([
            Forms\Components\Section::make('เนื้อหา')->schema([
                Forms\Components\TextInput::make('title')->label('หัวข้อ')->required()->maxLength(255),
                Forms\Components\TextInput::make('slug')->label('Slug')->maxLength(255)->helperText('ว่างไว้ให้สร้างอัตโนมัติจากหัวข้อ'),
                Forms\Components\Textarea::make('excerpt')->label('สรุปสั้น')->rows(3)->maxLength(500),
                Forms\Components\RichEditor::make('body')->label('เนื้อหา')->columnSpanFull(),
                Forms\Components\FileUpload::make('cover_path')
                    ->label('รูปปก')
                    ->image()
                    ->directory('corporate/posts')
                    ->disk('public')
                    ->imageEditor(),
            ])->columns(2),
            Forms\Components\Section::make('การเผยแพร่')->schema([
                Forms\Components\Select::make('status')
                    ->label('สถานะ')
                    ->options($canPublish
                        ? ['draft' => 'แบบร่าง', 'published' => 'เผยแพร่']
                        : ['draft' => 'แบบร่าง'])
                    ->required()
                    ->default('draft')
                    ->helperText($canPublish ? null : 'บัญชีนี้ไม่มีสิทธิ์ cms_publish — บันทึกได้เฉพาะแบบร่าง'),
                Forms\Components\DateTimePicker::make('published_at')
                    ->label('วันเผยแพร่')
                    ->seconds(false)
                    ->visible($canPublish),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('หัวข้อ')->searchable()->sortable()->limit(50),
                Tables\Columns\TextColumn::make('status')->label('สถานะ')->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'published' ? 'เผยแพร่' : 'แบบร่าง')
                    ->color(fn (string $state) => $state === 'published' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('published_at')->label('เผยแพร่')->dateTime('d/m/Y H:i')->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('updated_by')
                    ->label('แก้ไขโดย')
                    ->formatStateUsing(function ($state) {
                        if (! $state) {
                            return '—';
                        }
                        $user = User::query()->find($state);

                        return $user?->display_name ?? '#'.$state;
                    })
                    ->toggleable(),
                Tables\Columns\TextColumn::make('updated_at')->label('อัปเดต')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('สถานะ')
                    ->options([
                        'draft' => 'แบบร่าง',
                        'published' => 'เผยแพร่',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(fn (array $data): array => static::normalizePublishDates($data)),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizePublishDates(array $data): array
    {
        if (($data['status'] ?? '') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (($data['status'] ?? '') === 'draft') {
            // keep published_at for schedule history; public scope still requires published status
        }

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePosts::route('/'),
        ];
    }
}
