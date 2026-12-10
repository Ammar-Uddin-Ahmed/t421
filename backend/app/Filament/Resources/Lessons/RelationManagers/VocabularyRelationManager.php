<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** The lesson's vocabulary list (F-105). */
class VocabularyRelationManager extends RelationManager
{
    protected static string $relationship = 'vocabulary';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Vocabulary');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('term_ar')->label(__('Arabic'))->required()->maxLength(150)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('transliteration')->label(__('Transliteration'))->maxLength(150),
            TextInput::make('meaning_en')->label(__('Meaning (English)'))->required()->maxLength(200),
            TextInput::make('meaning_ar')->label(__('Meaning (Arabic)'))->maxLength(200)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('sort')->label(__('Sort'))->numeric()->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('term_ar')->label(__('Arabic')),
                TextColumn::make('transliteration')->label(__('Transliteration')),
                TextColumn::make('meaning_en')->label(__('Meaning'))->description(fn ($record): ?string => $record->meaning_ar),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
