<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Resources\Lessons\LessonResource;
use App\Models\CourseModule;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Modules & lessons');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title_en')
                    ->label(__('Title (English)'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('title_ar')
                    ->label(__('Title (Arabic)'))
                    ->required()
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'rtl']),
                TextInput::make('sort')
                    ->label(__('Sort'))
                    ->numeric()
                    ->default(fn (): int => (int) $this->getOwnerRecord()->modules()->max('sort') + 1),
                Repeater::make('lessons')
                    ->label(__('Lessons'))
                    ->relationship()
                    ->orderColumn('sort')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['title_en'] ?? null)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_en')
                            ->label(__('Title (English)'))
                            ->required(),
                        TextInput::make('title_ar')
                            ->label(__('Title (Arabic)'))
                            ->required()
                            ->extraInputAttributes(['dir' => 'rtl']),
                        TextInput::make('video_url')
                            ->label(__('Video URL'))
                            ->url(),
                        TextInput::make('duration_minutes')
                            ->label(__('Duration (minutes)'))
                            ->numeric()
                            ->default(15),
                        Toggle::make('is_preview')
                            ->label(__('Free preview')),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title_en')
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('sort')
                    ->label('#'),
                TextColumn::make('title_en')
                    ->label(__('Title'))
                    ->description(fn (CourseModule $record): string => $record->title_ar)
                    ->searchable(),
                TextColumn::make('lessons_count')
                    ->label(__('Lessons'))
                    ->counts('lessons'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('lessons')
                    ->label(__('Lessons'))
                    ->icon(Heroicon::OutlinedListBullet)
                    ->color('gray')
                    ->url(fn (CourseModule $record): string => LessonResource::getUrl('index', [
                        'filters' => ['course_module_id' => ['value' => $record->id]],
                    ])),
                DeleteAction::make(),
            ]);
    }
}
