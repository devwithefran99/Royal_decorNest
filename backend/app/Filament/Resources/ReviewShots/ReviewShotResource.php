<?php

namespace App\Filament\Resources\ReviewShots;

use App\Filament\Resources\ReviewShots\Pages\ManageReviewShots;
use App\Models\ReviewShot;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** "Straight from our inbox" on the home page: staff only tap where it is from and choose images. Without any, the section is left out. */
class ReviewShotResource extends Resource
{
    protected static ?string $model = ReviewShot::class;

    protected static string|UnitEnum|null $navigationGroup = 'Reviews';

    protected static ?string $navigationLabel = 'Homepage Screenshots';

    protected static ?string $modelLabel = 'screenshot';

    protected static ?string $pluralModelLabel = 'Homepage Screenshots';

    protected static ?string $slug = 'review-images';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([self::source(), self::upload('image')]);
    }

    public static function source(): ToggleButtons
    {
        return ToggleButtons::make('source')
            ->label('Where is it from?')
            ->options(ReviewShot::SOURCES)
            ->inline()
            ->required();
    }

    public static function upload(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->hiddenLabel()
            ->validationAttribute('image')
            ->image()
            ->disk('public')
            ->directory('review-shots')
            ->visibility('public')
            ->maxSize(5120)
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1000')
            ->automaticallyResizeImagesToHeight('2000')
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->required();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Done' : 'Change order'))
            ->contentGrid(['default' => 2, 'md' => 4, 'xl' => 5])
            ->columns([
                Stack::make([
                    ImageColumn::make('image')
                        ->disk('public')
                        ->visibility('public')
                        ->imageWidth('100%')
                        ->imageHeight('12rem')
                        ->extraImgAttributes(['alt' => 'Customer review', 'loading' => 'lazy', 'style' => 'object-fit: cover; object-position: top; border-radius: 0.5rem']),
                    TextColumn::make('source')->formatStateUsing(fn (string $state): string => ReviewShot::SOURCES[$state] ?? $state)->size('xs')->color('gray'),
                ]),
            ])
            ->recordActions([
                // Tap an image to change or delete it
                EditAction::make()
                    ->modalHeading('Screenshot')
                    ->extraModalFooterActions([DeleteAction::make()->cancelParentActions()]),
            ])
            ->recordAction('edit')
            ->paginated([24, 48])
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading('No screenshots yet')
            ->emptyStateDescription('Add screenshots of customer reviews to show them on the home page.');
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviewShots::route('/')];
    }
}
