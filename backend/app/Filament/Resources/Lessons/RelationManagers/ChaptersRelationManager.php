<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use App\Support\WebVtt;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Chapters of the lesson video (F-105): the player lists them and jumps to each one. */
class ChaptersRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Chapters');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('starts_at')->label(__('Starts at (seconds)'))->numeric()->minValue(0)->required(),
            TextInput::make('sort')->label(__('Sort'))->numeric()->default(0),
            TextInput::make('title_en')->label(__('Title (English)'))->required()->maxLength(150),
            TextInput::make('title_ar')->label(__('Title (Arabic)'))->maxLength(150)->extraInputAttributes(['dir' => 'rtl']),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label(__('Starts at'))->formatStateUsing(fn (int $state): string => WebVtt::clock($state)),
                TextColumn::make('title_en')->label(__('Title'))->description(fn ($record): ?string => $record->title_ar),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
