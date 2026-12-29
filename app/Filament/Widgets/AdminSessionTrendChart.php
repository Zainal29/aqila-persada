<?php

namespace App\Filament\Widgets;

use App\Models\ClassSession;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class AdminSessionTrendChart extends ChartWidget
{
    protected ?string $heading = 'Beban & Status Sesi Kelas (14 Hari)';

    protected ?string $description = 'Jadwal sesi 7 hari ke belakang hingga 6 hari ke depan.';

    protected ?string $maxHeight = '265px';

    protected static ?int $sort = 24;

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
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $appTimezone = config('app.timezone');
        $tz = is_string($appTimezone) && $appTimezone !== '' ? $appTimezone : 'UTC';
        $startWib = now()->timezone('Asia/Jakarta')->startOfDay()->subDays(7);
        $endWib = now()->timezone('Asia/Jakarta')->endOfDay()->addDays(6);
        $queryStart = $startWib->copy()->timezone($tz);
        $queryEnd = $endWib->copy()->timezone($tz);

        $labels = [];
        $scheduled = [];
        $completed = [];
        $attention = [];

        for ($i = 0; $i < 14; $i++) {
            $day = $startWib->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $localized = $day->locale('id');
            $labels[] = is_string($localized) ? $day->format('d/m') : $localized->translatedFormat('d M');
            $scheduled[$key] = 0;
            $completed[$key] = 0;
            $attention[$key] = 0;
        }

        $sessions = ClassSession::query()
            ->select(['scheduled_at', 'status', 'duration_flagged'])
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>=', $queryStart)
            ->where('scheduled_at', '<=', $queryEnd)
            ->get();

        foreach ($sessions as $session) {
            $key = $session->scheduled_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d');
            if (! array_key_exists($key, $scheduled)) {
                continue;
            }

            if ((bool) $session->duration_flagged || $session->status === 'cancelled') {
                $attention[$key]++;
            } elseif ($session->status === 'completed') {
                $completed[$key]++;
            } else {
                $scheduled[$key]++;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Terjadwal / Berjalan',
                    'data' => array_values($scheduled),
                    'backgroundColor' => '#7c2a94',
                    'borderRadius' => 5,
                ],
                [
                    'label' => 'Selesai',
                    'data' => array_values($completed),
                    'backgroundColor' => '#5cbf40',
                    'borderRadius' => 5,
                ],
                [
                    'label' => 'Ditandai / Batal',
                    'data' => array_values($attention),
                    'backgroundColor' => '#e11d48',
                    'borderRadius' => 5,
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
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                ],
                'y' => [
                    'stacked' => true,
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
