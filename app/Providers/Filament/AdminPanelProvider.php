<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use App\Filament\Pages\Auth\EditProfile;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Aqila Persada Admin')
            ->brandLogo(fn () => view('components.filament-brand-logo'))
            ->brandLogoHeight('2.4rem')
            ->favicon(asset('favicon.png?v=2'))
            ->login()
            ->profile(EditProfile::class, isSimple: false)
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->simplePageMaxContentWidth(Width::Small)
            ->font('Plus Jakarta Sans')
            ->colors([
                'primary' => [
                    50 => '#faf5fc',
                    100 => '#f4e9f7',
                    200 => '#e9d3f0',
                    300 => '#d6aee3',
                    400 => '#be7fd3',
                    500 => '#a340bf',
                    600 => '#6b2380',
                    700 => '#571b69',
                    800 => '#451553',
                    900 => '#361041',
                    950 => '#2b1335',
                ],
                'success' => '#2F8A1E',
                'info' => Color::Violet,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'gray' => Color::Slate,
            ])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('components.filament-admin-styles'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('components.filament-topbar-shortcuts'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn () => view('components.filament-login-header'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn () => view('components.filament-login-footer'))
            ->navigationGroups([
                NavigationGroup::make('Operasional Harian'),
                NavigationGroup::make('Pengguna, Mentor & Cabang'),
                NavigationGroup::make('Keuangan & Laporan'),
                NavigationGroup::make('Konten Website'),
                NavigationGroup::make('Pengaturan & Cek Sebelum Buka'),
                NavigationGroup::make('Admin & Sistem'),
                NavigationGroup::make('Situs Publik')
                    ->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Beranda')
                    ->group('Situs Publik')
                    ->icon(Heroicon::OutlinedHome)
                    ->url(fn (): string => route('home'))
                    ->openUrlInNewTab()
                    ->sort(1),
                NavigationItem::make('Pesan Kelas')
                    ->group('Situs Publik')
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->url(fn (): string => route('booking.create'))
                    ->openUrlInNewTab()
                    ->sort(2),
                NavigationItem::make('Cabang & Jadwal')
                    ->group('Situs Publik')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->url(fn (): string => route('branches.index'))
                    ->openUrlInNewTab()
                    ->sort(3),
                NavigationItem::make('Blog & Artikel')
                    ->group('Situs Publik')
                    ->icon(Heroicon::OutlinedNewspaper)
                    ->url(fn (): string => route('blog.index'))
                    ->openUrlInNewTab()
                    ->sort(4),
                NavigationItem::make('FAQ')
                    ->group('Situs Publik')
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->url(fn (): string => route('faq.index'))
                    ->openUrlInNewTab()
                    ->sort(5),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
