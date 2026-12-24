<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/** The page is one view, laid out for phones first. */
class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            View::make('filament.orders.details'),
        ]);
    }
}
