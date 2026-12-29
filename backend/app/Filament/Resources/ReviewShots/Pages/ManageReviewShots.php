<?php

namespace App\Filament\Resources\ReviewShots\Pages;

use App\Filament\Resources\ReviewShots\ReviewShotResource;
use App\Models\ReviewShot;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageReviewShots extends ManageRecords
{
    private const MAX_AT_ONCE = 20;

    protected static string $resource = ReviewShotResource::class;

    public function getSubheading(): ?string
    {
        return 'Reviews from Facebook, Messenger, WhatsApp and TikTok. They show on the home page. Tap one to change or delete it.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Add screenshots')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalDescription('Choose one or more. They go on the home page at once.')
                ->modalSubmitActionLabel('Upload')
                ->schema([
                    ReviewShotResource::source(),
                    ReviewShotResource::upload('images')->multiple()->maxFiles(self::MAX_AT_ONCE),
                ])
                ->action(function (array $data): void {
                    foreach ($data['images'] as $image) {
                        ReviewShot::create(['image' => $image, 'source' => $data['source']]);
                    }

                    $count = count($data['images']);
                    Notification::make()->title($count === 1 ? 'Screenshot added' : "{$count} screenshots added")->success()->send();
                }),
        ];
    }
}
