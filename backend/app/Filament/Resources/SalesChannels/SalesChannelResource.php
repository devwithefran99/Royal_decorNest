<?php

namespace App\Filament\Resources\SalesChannels;

use App\Filament\Resources\SalesChannels\Pages\ManageSalesChannels;
use App\Models\SalesChannel;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Places we sell. Staff add Facebook pages here; old ones are switched off, not deleted. */
class SalesChannelResource extends Resource
{
    protected static ?string $model = SalesChannel::class;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Pages & Shop';

    protected static ?string $modelLabel = 'page';

    protected static ?string $pluralModelLabel = 'Pages & Shop';

    protected static ?string $slug = 'sales-pages';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')
                ->label('Page name')
                ->placeholder('e.g. Royal DecorNest')
                ->required()
                ->maxLength(100)
                ->unique(ignoreRecord: true),
            Toggle::make('is_active')
                ->label('Show in New order')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Split::make([
                    TextColumn::make('name')->weight(FontWeight::SemiBold),
                    TextColumn::make('type')
                        ->formatStateUsing(fn (string $state): string => ['page' => 'Facebook page', 'shop' => 'Shop', 'website' => 'Website'][$state] ?? $state)
                        ->color('gray'),
                    TextColumn::make('is_active')
                        ->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off')
                        ->badge()
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                        ->grow(false),
                ])->from('xs'),
            ])
            ->recordActions([EditAction::make()])
            // Tapping a row opens the edit form (row buttons are hidden on phones)
            ->recordAction('edit')
            ->paginated(false);
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageSalesChannels::route('/')];
    }
}
