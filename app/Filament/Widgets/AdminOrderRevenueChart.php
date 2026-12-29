<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Facades\Filament;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class AdminOrderRevenueChart extends ChartWidget
{
    protected ?string $heading = 'Tren Nilai Pesanan & Pemasukan Lunas (14 Hari)';

    protected ?string $description = 'Perbandingan nilai pesanan masuk dan pembayaran yang sudah lunas dalam Rupiah.';

    protected ?string $maxHeight = '290px';

    protected static ?int $sort = 22;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $appTimezone = config('app.timezone');
        $tz = is_string($appTimezone) && $appTimezone !== '' ? $appTimezone : 'UTC';
        $todayWib = now()->timezone('Asia/Jakarta')->startOfDay();
        $startWib = $todayWib->copy()->subDays(13);
        $queryStart = $startWib->copy()->timezone($tz);

        $labels = [];
        $orderTotals = [];
        $paidTotals = [];

        for ($i = 0; $i < 14; $i++) {
            $day = $startWib->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $localized = $day->locale('id');
            $labels[] = is_string($localized) ? $day->format('d/m') : $localized->translatedFormat('d M');
            $orderTotals[$key] = 0.0;
            $paidTotals[$key] = 0.0;
        }

        $orders = Order::query()
            ->select(['created_at', 'total_amount', 'status'])
            ->where('created_at', '>=', $queryStart)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->get();

        foreach ($orders as $order) {
            $createdAt = $order->created_at;
            if (! $createdAt instanceof CarbonInterface) {
                continue;
            }
            $key = $createdAt->copy()->timezone('Asia/Jakarta')->format('Y-m-d');
            if (array_key_exists($key, $orderTotals)) {
                $orderTotals[$key] += is_numeric($order->total_amount) ? (float) $order->total_amount : 0.0;
            }
        }

        $invoices = Invoice::query()
            ->select(['paid_at', 'amount'])
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $queryStart)
            ->get();

        foreach ($invoices as $invoice) {
            $paidAt = $invoice->paid_at;
            if (! $paidAt instanceof CarbonInterface) {
                continue;
            }
            $key = $paidAt->copy()->timezone('Asia/Jakarta')->format('Y-m-d');
            if (array_key_exists($key, $paidTotals)) {
                $paidTotals[$key] += (float) $invoice->amount;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Nilai Pesanan Masuk',
                    'data' => array_values($orderTotals),
                    'borderColor' => '#6b2380',
                    'backgroundColor' => 'rgba(107, 35, 128, 0.14)',
                    'borderWidth' => 2.5,
                    'tension' => 0.35,
                    'fill' => true,
                    'pointRadius' => 3.5,
                    'pointHoverRadius' => 5,
                    'pointBackgroundColor' => '#6b2380',
                ],
                [
                    'label' => 'Pemasukan Lunas',
                    'data' => array_values($paidTotals),
                    'borderColor' => '#5cbf40',
                    'backgroundColor' => 'rgba(92, 191, 64, 0.16)',
                    'borderWidth' => 2.5,
                    'tension' => 0.35,
                    'fill' => true,
                    'pointRadius' => 3.5,
                    'pointHoverRadius' => 5,
                    'pointBackgroundColor' => '#2f8a1e',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array|RawJs
    {
        return RawJs::make(<<<'JS'
            {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const label = context.dataset.label || '';
                                const value = Number(context.parsed.y || 0);
                                return `${label}: Rp ${value.toLocaleString('id-ID')}`;
                            },
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => {
                                const num = Number(value || 0);
                                if (num >= 1000000) {
                                    const jt = (num / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 });
                                    return `Rp ${jt} jt`;
                                }
                                if (num >= 1000) {
                                    const rb = Math.round(num / 1000).toLocaleString('id-ID');
                                    return `Rp ${rb} rb`;
                                }
                                return `Rp ${num.toLocaleString('id-ID')}`;
                            },
                        },
                    },
                },
            }
        JS);
    }
}
