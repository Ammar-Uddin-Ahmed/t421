<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use App\Models\LessonCaption;
use App\Support\WebVtt;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Caption tracks of the lesson video, as WebVTT (F-105). A track stays a DRAFT, and is labelled so for learners,
 * until a person who checked it against the video clears the draft switch.
 */
class CaptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'captions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Captions');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('locale')->label(__('Language'))->required()
                ->options(['en' => __('English'), 'ar' => __('Arabic')])
                ->rule(fn (?LessonCaption $record): Unique => Rule::unique('lesson_captions', 'locale')
                    ->where('lesson_id', $this->getOwnerRecord()->getKey())->ignore($record?->getKey())),
            Textarea::make('vtt')->label(__('Captions (WebVTT)'))->rows(14)->required()
                ->helperText(__('Starts with WEBVTT, then one cue per block: 00:00:01.000 --> 00:00:04.000 and the text.'))
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (WebVtt::parse((string) $value) === []) {
                        $fail(__('This is not a WebVTT file with at least one cue.'));
                    }
                }),
            Toggle::make('is_draft')->label(__('Draft (machine-made or not yet checked)'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('locale')->label(__('Language')),
                IconColumn::make('is_draft')->label(__('Draft'))->boolean(),
                TextColumn::make('updated_at')->label(__('Updated'))->since(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
