<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\ShopRuleException;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\SalesChannel;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'New order';

    protected static bool $canCreateAnother = false;

    protected bool $keepPending = false;

    public function createPending(): void
    {
        $this->keepPending = true;
        $this->create();
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(OrderService::class)->createManual($data, confirm: ! $this->keepPending);
        } catch (ShopRuleException $e) {
            Notification::make()->title($e->getMessage())->danger()->persistent()->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()->label(fn (): string => $this->isShopSale() ? 'Complete sale' : 'Confirm order'),
            Action::make('createPending')
                ->label('Keep pending')
                ->color('gray')
                ->action('createPending')
                ->hidden(fn (): bool => $this->isShopSale()),
        ];
    }

    private function isShopSale(): bool
    {
        $id = $this->data['sales_channel_id'] ?? null;

        return filled($id) && (bool) SalesChannel::find($id)?->isShop();
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        $order = $this->getRecord();

        return "{$order->number} saved: {$order->status->getLabel()}";
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
