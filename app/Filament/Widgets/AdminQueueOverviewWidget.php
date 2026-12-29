<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ClassSessions\ClassSessionResource;
use App\Filament\Resources\Complaints\ComplaintResource;
use App\Filament\Resources\ManualTransferProofs\ManualTransferProofResource;
use App\Filament\Resources\MentorPayouts\MentorPayoutResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\AffiliateCommission;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Models\MentorPayout;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminQueueOverviewWidget extends StatsOverviewWidget
{
    protected ?string $heading = 'Antrean Tindakan & Keuangan';

    protected static ?int $sort = 21;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    protected function getColumns(): int|array|null
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 4];
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $user = Filament::auth()->user();
        $isOwner = $user instanceof User && $user->hasRole('pemilik');
        $appTimezone = config('app.timezone');
        $tz = is_string($appTimezone) && $appTimezone !== '' ? $appTimezone : 'UTC';
        $since30d = now()->timezone('Asia/Jakarta')->subDays(29)->startOfDay()->timezone($tz);

        $pendingProofs = ManualTransferProof::query()
            ->where('status', 'pending')
            ->count();

        $activeComplaints = Complaint::query()
            ->whereIn('status', ['open', 'reviewing'])
            ->count();

        if ($isOwner) {
            $rawRevenue = Invoice::query()
                ->whereNotNull('paid_at')
                ->where('paid_at', '>=', $since30d)
                ->sum('amount');
            $revenue30d = (float) $rawRevenue;
            $paidCount = Invoice::query()
                ->whereNotNull('paid_at')
                ->where('paid_at', '>=', $since30d)
                ->count();

            $firstCard = Stat::make('Pemasukan 30 Hari', 'Rp '.number_format($revenue30d, 0, ',', '.'))
                ->description($paidCount.' tagihan lunas')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->url(OrderResource::getUrl('index'));

            $pendingMentorPayouts = MentorPayout::query()
                ->whereNull('paid_at')
                ->whereNotIn('status', ['paid', 'cancelled', 'rejected'])
                ->count();
            $pendingCommissions = AffiliateCommission::query()
                ->whereNull('paid_at')
                ->whereNotIn('status', ['paid', 'cancelled', 'rejected'])
                ->count();

            $fourthCard = Stat::make('Pencairan Pending', (string) ($pendingMentorPayouts + $pendingCommissions))
                ->description($pendingMentorPayouts.' mentor · '.$pendingCommissions.' afiliator')
                ->descriptionIcon(Heroicon::OutlinedWallet)
                ->color(($pendingMentorPayouts + $pendingCommissions) > 0 ? 'warning' : 'success')
                ->url(MentorPayoutResource::getUrl('index'));
        } else {
            $orders30d = Order::query()
                ->where('created_at', '>=', $since30d)
                ->count();

            $firstCard = Stat::make('Pesanan 30 Hari', (string) $orders30d)
                ->description('Masuk dalam 30 hari terakhir')
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->color('primary')
                ->url(OrderResource::getUrl('index'));

            $pendingSessions = ClassSession::query()
                ->where('status', 'scheduled')
                ->whereNotIn('mentor_response', ['accepted', 'rejected', 'timeout'])
                ->count();

            $fourthCard = Stat::make('Sesi Perlu Respons', (string) $pendingSessions)
                ->description('Menunggu konfirmasi mentor')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color($pendingSessions > 0 ? 'warning' : 'success')
                ->url(ClassSessionResource::getUrl('index'));
        }

        return [
            $firstCard,
            Stat::make('Transfer Menunggu', (string) $pendingProofs)
                ->description($pendingProofs > 0 ? 'Perlu verifikasi manual' : 'Antrean bersih')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pendingProofs > 0 ? 'warning' : 'success')
                ->url(ManualTransferProofResource::getUrl('index')),
            Stat::make('Keluhan Aktif', (string) $activeComplaints)
                ->description($activeComplaints > 0 ? 'Status terbuka & ditinjau' : 'Tidak ada keluhan aktif')
                ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color($activeComplaints > 0 ? 'danger' : 'success')
                ->url(ComplaintResource::getUrl('index')),
            $fourthCard,
        ];
    }
}
