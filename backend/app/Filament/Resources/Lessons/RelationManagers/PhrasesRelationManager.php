<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use App\Exceptions\PhraseReviewException;
use App\Models\Dialect;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Services\PhraseService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Speaking phrases of a lesson. Variants are authored as drafts; only an admin (or a flagged content
 * reviewer) can publish one, and the clicking user becomes the named reviewer.
 */
class PhrasesRelationManager extends RelationManager
{
    protected static string $relationship = 'phrases';

    public int $publishedBeforeEdit = 0;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Phrases');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('meaning_en')
                    ->label(__('Meaning (English)'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('meaning_ar')
                    ->label(__('Meaning (Arabic)'))
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('tip_en')
                    ->label(__('Tip (English)'))
                    ->rows(2),
                Textarea::make('tip_ar')
                    ->label(__('Tip (Arabic)'))
                    ->rows(2)
                    ->extraInputAttributes(['dir' => 'rtl']),
                TextInput::make('sort')
                    ->label(__('Sort'))
                    ->numeric()
                    ->default(fn (): int => (int) $this->getOwnerRecord()->phrases()->max('sort') + 1),
                Repeater::make('variants')
                    ->label(__('Accents'))
                    ->helperText(__('New accents are saved as drafts. A reviewer publishes them with the Publish action. Editing reviewed content sends it back to draft.'))
                    ->relationship()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['transliteration'] ?? $state['text_ar'] ?? null)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('dialect_id')
                            ->label(__('Accent'))
                            ->options(fn (): array => Dialect::active()->pluck('name_en', 'id')->all())
                            ->required()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                        TextInput::make('text_ar')
                            ->label(__('Arabic text'))
                            ->required()
                            ->maxLength(255)
                            ->extraInputAttributes(['dir' => 'rtl']),
                        TextInput::make('transliteration')
                            ->label(__('Transliteration'))
                            ->maxLength(255),
                        FileUpload::make('audio_path')
                            ->label(__('Audio'))
                            ->disk('local')
                            ->directory('phrase-audio')
                            ->visibility('private')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp4', 'audio/wav', 'audio/x-wav', 'audio/ogg']),
                        Repeater::make('words')
                            ->label(__('Word glosses'))
                            ->relationship()
                            ->orderColumn('position')
                            ->defaultItems(0)
                            ->columns(3)
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('text_ar')
                                    ->label(__('Word'))
                                    ->extraInputAttributes(['dir' => 'rtl']),
                                TextInput::make('gloss_en')
                                    ->label(__('Gloss (English)'))
                                    ->required(),
                                TextInput::make('gloss_ar')
                                    ->label(__('Gloss (Arabic)'))
                                    ->extraInputAttributes(['dir' => 'rtl']),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('meaning_en')
            ->modifyQueryUsing(fn ($query) => $query->with('variants.dialect'))
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('sort')
                    ->label('#'),
                TextColumn::make('meaning_en')
                    ->label(__('Meaning'))
                    ->description(fn (LessonPhrase $record): string => (string) $record->meaning_ar)
                    ->searchable(),
                TextColumn::make('variants_summary')
                    ->label(__('Accents'))
                    ->state(fn (LessonPhrase $record): string => $record->variants
                        ->map(fn (PhraseVariant $v): string => $v->dialect->name_en.' ('.__($v->status).')')
                        ->implode(', ')),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                $this->publishAction(),
                $this->unpublishAction(),
                EditAction::make()
                    ->before(function (LessonPhrase $record): void {
                        $this->publishedBeforeEdit = $record->variants()->published()->count();
                    })
                    ->after(function (LessonPhrase $record): void {
                        if ($record->variants()->published()->count() < $this->publishedBeforeEdit) {
                            Notification::make()->warning()->title(__('Editing reviewed content sends it back to draft.'))->send();
                        }
                    }),
                DeleteAction::make(),
            ]);
    }

    private function publishAction(): Action
    {
        return Action::make('publishVariant')
            ->label(__('Publish'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (): bool => (bool) auth()->user()?->canReviewContent())
            ->schema(fn (LessonPhrase $record): array => [
                Select::make('variant_id')
                    ->label(__('Accent'))
                    ->options(fn (): array => $record->variants()->where('status', '!=', PhraseVariant::PUBLISHED)
                        ->with('dialect')->get()->mapWithKeys(fn (PhraseVariant $v): array => [$v->id => $v->dialect->name_en.' · '.$v->text_ar])->all())
                    ->required(),
                TextInput::make('credential_en')
                    ->label(__('Reviewer credential (English)'))
                    ->placeholder('native Gulf speaker')
                    ->maxLength(255),
                TextInput::make('credential_ar')
                    ->label(__('Reviewer credential (Arabic)'))
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'rtl']),
            ])
            ->action(function (array $data, LessonPhrase $record, PhraseService $phrases): void {
                $variant = $record->variants()->findOrFail($data['variant_id']);

                try {
                    $phrases->publish($variant, auth()->user(), $data['credential_en'] ?? null, $data['credential_ar'] ?? null);
                } catch (PhraseReviewException) {
                    Notification::make()->danger()->title(__('Only a reviewer can publish.'))->send();

                    return;
                }

                Notification::make()->success()->title(__('Published'))->send();
            });
    }

    private function unpublishAction(): Action
    {
        return Action::make('unpublishVariant')
            ->label(__('Unpublish'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('gray')
            ->visible(fn (): bool => (bool) auth()->user()?->canReviewContent())
            ->schema(fn (LessonPhrase $record): array => [
                Select::make('variant_id')
                    ->label(__('Accent'))
                    ->options(fn (): array => $record->variants()->published()
                        ->with('dialect')->get()->mapWithKeys(fn (PhraseVariant $v): array => [$v->id => $v->dialect->name_en.' · '.$v->text_ar])->all())
                    ->required(),
            ])
            ->action(function (array $data, LessonPhrase $record, PhraseService $phrases): void {
                $phrases->unpublish($record->variants()->findOrFail($data['variant_id']));

                Notification::make()->success()->title(__('Unpublished'))->send();
            });
    }
}
