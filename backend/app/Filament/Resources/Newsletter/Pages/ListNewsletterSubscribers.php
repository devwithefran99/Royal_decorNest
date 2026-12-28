<?php

namespace App\Filament\Resources\Newsletter\Pages;

use App\Filament\Resources\Newsletter\NewsletterResource;
use App\Models\NewsletterSubscriber;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterResource::class;

    protected static ?string $title = 'Newsletter';

    public function getSubheading(): ?string
    {
        $count = NewsletterSubscriber::count();

        return $count === 1 ? '1 person wants news from the shop.' : "{$count} people want news from the shop.";
    }

    protected function getHeaderActions(): array
    {
        return [
            // The browser only lets a page copy on https or localhost
            Action::make('copyAll')
                ->label('Copy all emails')
                ->icon(Heroicon::OutlinedClipboardDocument)
                ->color('gray')
                ->visible(fn (): bool => NewsletterSubscriber::exists())
                ->alpineClickHandler(fn (): string => 'window.navigator.clipboard?.writeText('.Js::from(NewsletterSubscriber::orderBy('id')->pluck('email')->implode(', ')).")
                    .then(() => new FilamentNotification().title('Copied').success().send())"),
        ];
    }
}
