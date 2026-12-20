<?php

namespace App\Filament\Resources\Quizzes;

use App\Enums\QuizKind;
use App\Filament\Resources\Quizzes\Pages\CreateQuiz;
use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Filament\Resources\Quizzes\Pages\ListQuizzes;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\Standards\QtiExport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class QuizResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title_en';

    public static function getModelLabel(): string
    {
        return __('Quiz');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Quizzes');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('lesson_id')
                            ->label(__('Lesson'))
                            ->options(fn (): array => static::lessonOptions())
                            ->searchable()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->helperText(__('A lesson can have one quiz.'))
                            ->columnSpanFull(),
                        TextInput::make('title_en')->label(__('Title (English)'))->required(),
                        TextInput::make('title_ar')->label(__('Title (Arabic)'))->required()->extraInputAttributes(['dir' => 'rtl']),
                        TextInput::make('pass_percent')
                            ->label(__('Pass mark (%)'))
                            ->required()->numeric()->minValue(1)->maxValue(100)->default(70),
                        TextInput::make('points_reward')
                            ->label(__('Points for first pass'))
                            ->required()->numeric()->minValue(0)->default(20),
                        // F-073: an exam is timed by the server, never shows the correct answers and counts for the certificate.
                        Select::make('kind')
                            ->label(__('Type'))
                            ->options(QuizKind::class)
                            ->default(QuizKind::Practice)
                            ->live()
                            ->required(),
                        TextInput::make('time_limit_minutes')
                            ->label(__('Time limit (minutes)'))
                            ->numeric()->minValue(1)->maxValue(300)
                            ->visible(fn (Get $get): bool => static::isExamKind($get('kind'))),
                        TextInput::make('max_attempts')
                            ->label(__('Attempts allowed'))
                            ->numeric()->minValue(1)->maxValue(10)
                            ->helperText(__('Leave empty for no limit.'))
                            ->visible(fn (Get $get): bool => static::isExamKind($get('kind'))),
                        Toggle::make('is_published')->label(__('Published'))->default(true),
                    ]),
                Section::make(__('Questions'))
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('questions')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort')
                            ->collapsible()
                            ->minItems(1)
                            ->itemLabel(fn (array $state): ?string => $state['prompt_en'] ?? null)
                            ->schema([
                                Textarea::make('prompt_en')->label(__('Question (English)'))->required()->rows(2),
                                Textarea::make('prompt_ar')->label(__('Question (Arabic)'))->required()->rows(2)->extraInputAttributes(['dir' => 'rtl']),
                                Repeater::make('options')
                                    ->label(__('Options'))
                                    ->minItems(2)
                                    ->maxItems(6)
                                    ->columnSpanFull()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('en')->label(__('Option (English)'))->required(),
                                        TextInput::make('ar')->label(__('Option (Arabic)'))->required()->extraInputAttributes(['dir' => 'rtl']),
                                    ]),
                                TextInput::make('correct_index')
                                    ->label(__('Correct option number'))
                                    ->helperText(__('1 is the first option.'))
                                    ->required()->numeric()->minValue(1)->maxValue(6)
                                    ->formatStateUsing(fn (?int $state): ?int => $state === null ? null : $state + 1)
                                    ->dehydrateStateUsing(fn ($state): int => (int) $state - 1),
                                Textarea::make('explanation_en')->label(__('Explanation (English)'))->rows(2),
                                Textarea::make('explanation_ar')->label(__('Explanation (Arabic)'))->rows(2)->extraInputAttributes(['dir' => 'rtl']),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }

    /** @return array<int, string> */
    public static function lessonOptions(): array
    {
        return Lesson::query()
            ->with('module.course:id,title_en')
            ->get()
            ->mapWithKeys(fn ($lesson): array => [$lesson->id => ($lesson->module?->course?->title_en ?? '—').' › '.$lesson->title_en])
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('lesson.module.course')->withCount('questions'))
            ->columns([
                TextColumn::make('lesson.module.course.title_en')->label(__('Course'))->toggleable(),
                TextColumn::make('lesson.title_en')->label(__('Lesson')),
                TextColumn::make('title_en')->label(__('Title'))->description(fn (Quiz $record): string => $record->title_ar)->searchable(['title_en', 'title_ar']),
                TextColumn::make('questions_count')->label(__('Questions')),
                TextColumn::make('pass_percent')->label(__('Pass mark'))->suffix('%'),
                IconColumn::make('is_published')->label(__('Published'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                // F-075: IMS QTI 2.1 package for another LMS or item bank.
                Action::make('exportQti')
                    ->label(__('Export QTI'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->schema([Select::make('locale')->label(__('Language'))->options(['en' => 'English', 'ar' => 'العربية'])->default('en')->required()])
                    ->action(function (Quiz $record, array $data) {
                        $export = app(QtiExport::class);

                        return response()->download($export->zip($record, $data['locale']), $export->filename($record, $data['locale']))->deleteFileAfterSend();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuizzes::route('/'),
            'create' => CreateQuiz::route('/create'),
            'edit' => EditQuiz::route('/{record}/edit'),
        ];
    }

    private static function isExamKind(mixed $kind): bool
    {
        return ($kind instanceof QuizKind ? $kind : QuizKind::tryFrom((string) $kind)) === QuizKind::Exam;
    }
}
