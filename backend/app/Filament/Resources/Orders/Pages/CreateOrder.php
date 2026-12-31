<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\ShopRuleException;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\SalesChannel;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'New order';

    protected static bool $canCreateAnother = false;

    protected bool $keepPending = false;

    /** Set when this order replaces a returned one. Locked: the browser cannot point it at another return. */
    #[Locked]
    public ?int $exchangeReturnId = null;

    /** Opened from a return (?return=5): the same products to the same customer. */
    protected function afterFill(): void
    {
        $return = OrderReturn::with(['order.channel', 'items.orderItem'])->find(request()->integer('return'));

        if (! $return || $return->replacement()) {
            return;
        }

        $this->exchangeReturnId = $return->id;
        $order = $return->order;
        $items = $return->items->map(fn (OrderReturnItem $item): array => [
            'product_variant_id' => $item->orderItem->product_variant_id,
            'quantity' => $item->quantity,
            'unit_price' => $item->orderItem->unit_price,
        ]);
        // Same discount as before, so the same product costs the customer nothing more
        $discount = $items->sum(fn (array $item): int => $item['quantity'] * $item['unit_price']) - $return->goods_value;

        $this->data = [
            ...$this->data,
            'sales_channel_id' => $order->channel->is_active ? $order->sales_channel_id : $this->data['sales_channel_id'],
            'items' => $items->keyBy(fn (): string => (string) Str::uuid())->all(),
            'customer_phone' => $order->customer_phone,
            'customer_name' => $order->customer_name,
            'address' => $order->address,
            'zone' => $order->zone ?? 'inside',
            'delivery_charge' => $this->deliveryFor($return),
            'discount' => $discount ?: null,
        ];
    }

    /**
     * The customer kept something and paid its delivery: when we sent the rest broken or
     * wrong, they do not pay delivery twice.
     */
    private function deliveryFor(OrderReturn $return): int
    {
        return $return->reason->isOurFault() && $return->order->isPartReturned()
            ? 0
            : $return->order->delivery_charge;
    }

    public function getSubheading(): ?string
    {
        $return = $this->exchangeReturn();

        return $return ? "Exchange for {$return->order->number}."
            .($return->creditLeft() ? ' ৳'.number_format($return->creditLeft()).' the customer paid before is taken off.' : '') : null;
    }

    public function exchangeReturn(): ?OrderReturn
    {
        return $this->exchangeReturnId ? OrderReturn::with(['order.channel', 'exchangeOrders'])->find($this->exchangeReturnId) : null;
    }

    public function createPending(): void
    {
        $this->keepPending = true;
        $this->create();
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(OrderService::class)->createManual($data, confirm: ! $this->keepPending, exchange: $this->exchangeReturnId ? OrderReturn::findOrFail($this->exchangeReturnId) : null);
        } catch (ShopRuleException $e) {
            Notification::make()->title($e->getMessage())->danger()->persistent()->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()->label('Confirm order'),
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
