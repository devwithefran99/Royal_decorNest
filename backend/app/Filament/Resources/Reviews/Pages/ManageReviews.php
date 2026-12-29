<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageReviews extends ManageRecords
{
    protected static string $resource = ReviewResource::class;

    public function getSubheading(): ?string
    {
        return 'Customers write these on the website. After you approve one, it shows on that product’s page.';
    }

    public function getTabs(): array
    {
        $tab = fn (ReviewStatus $status): Tab => Tab::make($status->getLabel())
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));

        return [
            'pending' => $tab(ReviewStatus::Pending)->badge(fn (): ?int => Review::pending()->count() ?: null)->badgeColor('danger'),
            'approved' => $tab(ReviewStatus::Approved),
            'rejected' => $tab(ReviewStatus::Rejected),
            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Review::pending()->exists() ? 'pending' : 'all';
    }
}
