<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class AdminOrderStatusChart extends ChartWidget
{
    protected ?string $heading = 'Sebaran Status Pesanan';

    protected ?string $description = 'Proporsi seluruh pesanan berdasarkan status saat ini.';

    protected ?string $maxHeight = '265px';

    protected static ?int $sort = 23;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $rows = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $map = [
            'awaiting_payment' => ['label' => 'Menunggu Bayar', 'color' => '#f59e0b'],
            'active' => ['label' => 'Aktif', 'color' => '#5cbf40'],
            'completed' => ['label' => 'Selesai', 'color' => '#6b2380'],
            'cancelled' => ['label' => 'Dibatalkan', 'color' => '#e11d48'],
            'expired' => ['label' => 'Kedaluwarsa', 'color' => '#64748b'],
        ];

        $labels = [];
        $data = [];
        $colors = [];

        foreach ($map as $status => $cfg) {
            $raw = $rows[$status] ?? 0;
            $labels[] = $cfg['label'];
            $data[] = is_numeric($raw) ? (int) $raw : 0;
            $colors[] = $cfg['color'];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Pesanan',
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'cutout' => '62%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
        ];
    }
}
