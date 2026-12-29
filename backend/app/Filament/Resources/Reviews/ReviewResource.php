<?php

namespace App\Filament\Resources\Reviews;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Review;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** What customers wrote on the product pages. Staff only approve or reject; approved ones are on the website. */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|UnitEnum|null $navigationGroup = 'Reviews';

    protected static ?string $navigationLabel = 'Customer Reviews';

    protected static ?string $modelLabel = 'review';

    protected static ?string $pluralModelLabel = 'Customer Reviews';

    protected static ?string $slug = 'reviews';

    protected static ?int $navigationSort = 2;

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextEntry::make('rating')->hiddenLabel()->formatStateUsing(self::stars(...))->color('primary'),
            TextEntry::make('product.name')->label('Product'),
            TextEntry::make('comment')->label('Review')->formatStateUsing(fn (string $state): string => nl2br(e($state)))->html(),
            ImageEntry::make('photos')
                ->disk('public')
                ->visibility('public')
                ->imageWidth('100%')
                ->imageHeight('auto')
                ->visible(fn (Review $record): bool => filled($record->photos)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product'))
            ->searchPlaceholder('Search name, product or review')
            // Like orders: two big buttons under each one on phones
            ->recordClasses('rd-order-record')
            ->columns([
                Stack::make([
                    TextColumn::make('rating')->formatStateUsing(self::stars(...))->color('primary'),
                    TextColumn::make('name')->weight(FontWeight::SemiBold)->searchable(),
                    TextColumn::make('product.name')->color('gray')->size('xs')->wrap()->searchable(),
                    TextColumn::make('comment')->limit(200)->wrap()->searchable(),
                    ImageColumn::make('photos')->disk('public')->visibility('public')->imageSize(64)->square(),
                    TextColumn::make('status')->badge(),
                    TextColumn::make('created_at')->since()->dateTimeTooltip('j M Y, g:i A')->color('gray')->size('xs'),
                ])->space(1),
            ])
            ->recordActions([
                self::move('approve', 'Approve', ReviewStatus::Approved, 'It is on the website now.')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success'),
                self::move('reject', 'Reject', ReviewStatus::Rejected, 'It is not on the website.')
                    ->label(fn (Review $record): string => $record->status === ReviewStatus::Approved ? 'Take off website' : 'Reject')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray'),
                // Opens with a tap on the review: big photos and Delete
                ViewAction::make()
                    ->modalHeading(fn (Review $record): string => $record->name)
                    ->extraModalFooterActions([DeleteAction::make()->cancelParentActions()])
                    ->extraAttributes(['style' => 'display: none']),
            ])
            ->recordAction('view')
            ->paginated([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedStar)
            ->emptyStateHeading('No reviews here')
            ->emptyStateDescription('Reviews customers write on a product page come here first.');
    }

    private static function move(string $name, string $label, ReviewStatus $status, string $done): Action
    {
        return Action::make($name)
            ->label($label)
            ->button()
            ->visible(fn (Review $record): bool => $record->status !== $status)
            ->action(function (Review $record) use ($status, $done): void {
                $record->update(['status' => $status]);
                Notification::make()->title($done)->success()->send();
            });
    }

    private static function stars(int $state): string
    {
        return str_repeat('★', $state).str_repeat('☆', 5 - $state);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) (Review::pending()->count() ?: '') ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}
