<?php

namespace App\Filament\Resources\Newsletter;

use App\Filament\Resources\Newsletter\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Emails people left on the home page. They add themselves; staff only remove those who ask. */
class NewsletterResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Newsletter';

    protected static ?string $modelLabel = 'subscriber';

    protected static ?string $slug = 'newsletter';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search email')
            ->columns([
                Stack::make([
                    TextColumn::make('email')->weight(FontWeight::SemiBold)->searchable()->extraAttributes(['class' => 'break-all']),
                    TextColumn::make('created_at')->dateTime('j M Y, g:i A')->size('xs')->color('gray'),
                ])->space(1),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('Remove')
                    ->modalHeading(fn (NewsletterSubscriber $record): string => "Remove {$record->email}?")
                    ->modalSubmitActionLabel('Yes, remove')
                    ->successNotificationTitle('Removed'),
            ])
            // Row buttons are hidden on phones, so tapping the row asks too
            ->recordAction('delete')
            ->paginated([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedEnvelope)
            ->emptyStateHeading('No emails yet')
            ->emptyStateDescription('Emails from the form on the home page show up here.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }
}
