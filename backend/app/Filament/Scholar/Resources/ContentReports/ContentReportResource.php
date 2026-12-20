<?php

namespace App\Filament\Scholar\Resources\ContentReports;

use App\Filament\Scholar\Resources\ContentReports\Pages\ListContentReports;
use App\Models\ContentReport;
use App\Services\ContentReviewService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

/** Reports that published content is wrong (F-066). Accepting one withdraws the item until a corrected version is approved. */
class ContentReportResource extends Resource
{
    protected static ?string $model = ContentReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Error report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Error reports');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ContentReport::query()->where('status', 'open')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('item'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Reported'))->dateTime(),
                TextColumn::make('item.title_en')->label(__('Item'))->wrap(),
                TextColumn::make('version')->label(__('Version')),
                TextColumn::make('category')->label(__('Category'))->badge(),
                TextColumn::make('note')->label(__('Report'))->wrap()->limit(200),
                TextColumn::make('status')->label(__('Status'))->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->default('open')->options(['open' => __('Open'), 'accepted' => __('Accepted'), 'rejected' => __('Rejected')]),
            ])
            ->recordActions([
                Action::make('accept')
                    ->label(__('Accept and withdraw'))
                    ->color('danger')
                    ->visible(fn (ContentReport $record): bool => $record->status === 'open')
                    ->schema([Textarea::make('resolution')->label(__('What is wrong'))->required()->maxLength(2000)])
                    ->action(fn (ContentReport $record, array $data) => static::run(fn () => app(ContentReviewService::class)->resolveReport($record, auth()->user(), true, $data['resolution']))),
                Action::make('reject')
                    ->label(__('Reject'))
                    ->color('gray')
                    ->visible(fn (ContentReport $record): bool => $record->status === 'open')
                    ->schema([Textarea::make('resolution')->label(__('Why the content stays'))->required()->maxLength(2000)])
                    ->action(fn (ContentReport $record, array $data) => static::run(fn () => app(ContentReviewService::class)->resolveReport($record, auth()->user(), false, $data['resolution']))),
            ]);
    }

    private static function run(callable $action): void
    {
        try {
            $action();
            Notification::make()->success()->title(__('Saved.'))->send();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListContentReports::route('/')];
    }
}
