<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ClassSessions\ClassSessionResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ClassSession;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOperationsOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $heading = 'Ringkasan Operasional';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $activeOrders = Order::query()->where('status', 'active')->count();
        $awaitingOrders = Order::query()->where('status', 'awaiting_payment')->count();
        $todaySessions = ClassSession::query()->whereDate('scheduled_at', today())->count();
        $flaggedSessions = ClassSession::query()->where('duration_flagged', true)->count();

        return [
            Stat::make('Pesanan Aktif', $activeOrders)
                ->description('Paket sedang berjalan')
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->color('success')
                ->url(OrderResource::getUrl('index')),
            Stat::make('Menunggu Pembayaran', $awaitingOrders)
                ->description('Belum lunas atau terverifikasi')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($awaitingOrders > 0 ? 'warning' : 'gray')
                ->url(OrderResource::getUrl('index')),
            Stat::make('Sesi Hari Ini', $todaySessions)
                ->description('Terjadwal tanggal '.today()->translatedFormat('d M Y'))
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info')
                ->url(ClassSessionResource::getUrl('index')),
            Stat::make('Sesi Ditandai Durasi', $flaggedSessions)
                ->description('Perlu dicek staf jaga')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($flaggedSessions > 0 ? 'danger' : 'success')
                ->url(ClassSessionResource::getUrl('index')),
        ];
    }
}
