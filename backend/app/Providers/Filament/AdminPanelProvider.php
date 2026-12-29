<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('app.admin_path'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->authGuard('admin')
            ->login()
            ->brandName('Royal DecorNest')
            ->brandLogo(asset('images/logo.webp'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/favicon.svg'))
            ->font('Public Sans')
            // Day mode until someone taps the moon; their choice is kept in their browser
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarWidth('16.25rem')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // Keeps the login page out of Google
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => new HtmlString('<meta name="robots" content="noindex, nofollow">'))
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, fn () => view('filament.topbar.bar'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.topbar.user'))
            ->colors([
                'primary' => Color::hex('#c9961c'),
            ])
            // Sidebar groups, in order, with their icons. Pages pick their group via $navigationGroup.
            ->navigationGroups(
                collect([
                    'Sales' => Heroicon::OutlinedShoppingCart,
                    'Delivery' => Heroicon::OutlinedTruck,
                    'Catalog' => Heroicon::OutlinedTag,
                    'Reviews' => Heroicon::OutlinedStar,
                    'Inventory' => Heroicon::OutlinedArchiveBox,
                    'Customers' => Heroicon::OutlinedUsers,
                    'Marketing' => Heroicon::OutlinedMegaphone,
                    'Finance' => Heroicon::OutlinedBanknotes,
                    'Reports' => Heroicon::OutlinedChartBar,
                    'Content' => Heroicon::OutlinedPencilSquare,
                    'Organization' => Heroicon::OutlinedBuildingOffice2,
                    'Settings' => Heroicon::OutlinedCog6Tooth,
                ])
                    ->map(fn (Heroicon $icon, string $label) => NavigationGroup::make($label)->icon($icon)->collapsible())
                    ->values()
                    ->all()
            )
            // Accordion: only the open page's group starts expanded.
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.sidebar.accordion'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
