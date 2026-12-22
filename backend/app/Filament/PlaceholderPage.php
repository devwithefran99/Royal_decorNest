<?php

namespace App\Filament;

use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

/**
 * An empty admin page that holds a sidebar slot until its module is built.
 * Each module's page extends this, then gets replaced by the real page or resource.
 */
abstract class PlaceholderPage extends Page
{
    protected string $view = 'filament.pages.placeholder';

    /**
     * Sidebar groups carry the icon, so items inside them show none
     * (Filament does not allow both). The icon is still used on the page itself.
     */
    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getPageIcon(): string|BackedEnum|null
    {
        return static::$navigationIcon;
    }
}
