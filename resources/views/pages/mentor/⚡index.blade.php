<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Portal Mentor')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->with('branch')->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function upcomingSessions(): Collection
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return new Collection;
        }

        return ClassSession::query()
            ->with(['order.student', 'order.package', 'order.branch', 'order.latestInvoice'])
            ->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
            ->whereHas('order', function ($query): void {
                $query->where('status', 'active')
                    ->whereHas('latestInvoice', fn ($invoiceQuery) => $invoiceQuery->where('status', InvoiceStatus::Paid->value));
            })
            ->where(function ($query) use ($profile): void {
                $query->where('mentor_id', $profile->id)
                    ->orWhere(function ($fallback) use ($profile): void {
                        $fallback->whereNull('mentor_id')
                            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('mentor_id', $profile->id));
                    });
            })
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return array{pending_response: int, active_sessions: int, unpaid_payout: float, paid_payout: float}
     */
    #[Computed]
    public function stats(): array
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return [
                'pending_response' => 0,
                'active_sessions' => 0,
                'unpaid_payout' => 0.0,
                'paid_payout' => 0.0,
            ];
        }

        $baseSessionQuery = ClassSession::query()
            ->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
            ->whereHas('order', function ($query): void {
                $query->where('status', 'active')
                    ->whereHas('latestInvoice', fn ($invoiceQuery) => $invoiceQuery->where('status', InvoiceStatus::Paid->value));
            })
            ->where(function ($query) use ($profile): void {
                $query->where('mentor_id', $profile->id)
                    ->orWhere(function ($fallback) use ($profile): void {
                        $fallback->whereNull('mentor_id')
                            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('mentor_id', $profile->id));
                    });
            });

        $payouts = MentorPayout::query()->where('mentor_id', $profile->id)->get();

        return [
            'pending_response' => (clone $baseSessionQuery)->whereIn('status', ['scheduled', 'rescheduled'])->where('mentor_response', 'pending')->count(),
            'active_sessions' => (clone $baseSessionQuery)->count(),
            'unpaid_payout' => round((float) $payouts->whereIn('status', ['pending', 'held'])->sum('amount'), 2),
            'paid_payout' => round((float) $payouts->where('status', 'paid')->sum('amount'), 2),
        ];
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Portal Mentor') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Kelola profil mengajar, jadwal sesi, cabang mandiri, rapor QR, dan pencairan honor.') }}
        </flux:text>
    </div>

    <x-mentor-nav />

    @php($user = Auth::user())
    @php($prof = $this->profile)
    @php($branch = $prof?->branch)

    @if ($user instanceof User && $user->isBlocked())
        <flux:callout variant="danger" icon="no-symbol">
            <flux:callout.heading>{{ __('Akun Sedang Diblokir') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Hubungi Admin Pusat untuk informasi lebih lanjut mengenai status akun Anda.') }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($prof === null)
        <flux:callout variant="warning" icon="user-plus">
            <flux:callout.heading>{{ __('Belum Terdaftar sebagai Mentor') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Lengkapi profil, koordinat domisili, serta dokumen CV dan sertifikat untuk mengajukan diri sebagai mentor.') }}
            </flux:callout.text>
        </flux:callout>

        <div>
            <flux:button :href="route('mentor.profile')" wire:navigate variant="primary">
                {{ __('Daftar Jadi Mentor') }}
            </flux:button>
        </div>
    @elseif ($prof->status === 'pending')
        <flux:callout variant="warning" icon="clock">
            <flux:callout.heading>{{ __('Pengajuan Menunggu Verifikasi Admin Pusat') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Profil mentor Anda sedang diperiksa. Anda dapat melihat status dokumen di halaman Profil & Dokumen.') }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($prof->status === 'rejected')
        <flux:callout variant="danger" icon="x-circle">
            <flux:callout.heading>{{ __('Pengajuan Mentor Ditolak') }}</flux:callout.heading>
            <flux:callout.text>
                {{ $prof->rejection_reason ?: __('Silakan perbaiki data profil atau dokumen Anda dan ajukan ulang.') }}
            </flux:callout.text>
        </flux:callout>

        <div>
            <flux:button :href="route('mentor.profile')" wire:navigate variant="primary">
                {{ __('Perbaiki & Ajukan Ulang') }}
            </flux:button>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Menunggu Konfirmasi') }}</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums">{{ $this->stats['pending_response'] }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Sesi Aktif') }}</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums">{{ $this->stats['active_sessions'] }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Status Cabang Mandiri') }}</div>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if ($branch instanceof Branch)
                        <flux:badge :color="match ($branch->status) {
                            'approved' => 'green',
                            'survey' => 'blue',
                            'rejected' => 'red',
                            'revoked' => 'zinc',
                            default => 'amber',
                        }">
                            {{ match ($branch->status) {
                                'pending' => 'Menunggu',
                                'survey' => 'Survei',
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                'revoked' => 'Dicabut',
                                default => ucfirst($branch->status),
                            } }}
                        </flux:badge>
                        @if ($branch->purple_verified_at !== null)
                            <flux:badge color="purple">{{ __('Ungu') }}</flux:badge>
                        @endif
                    @else
                        <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Belum Diajukan') }}</span>
                    @endif
                </div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Honor Dibayar') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                    Rp {{ number_format($this->stats['paid_payout'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    {{ __('Pending/Hold: Rp :amount', ['amount' => number_format($this->stats['unpaid_payout'], 0, ',', '.')]) }}
                </div>
            </div>
        </div>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Jadwal Sesi Terdekat') }}</flux:heading>
                <flux:button :href="route('mentor.sessions')" wire:navigate size="sm">
                    {{ __('Kelola Semua Sesi') }}
                </flux:button>
            </div>

            @if ($this->upcomingSessions->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada sesi aktif yang ditugaskan kepada Anda.') }}
                </flux:text>
            @else
                <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($this->upcomingSessions as $session)
                        @php($order = $session->order)
                        <div wire:key="mentor-upcoming-{{ $session->id }}" class="flex flex-wrap items-start justify-between gap-3 py-3">
                            <div class="space-y-1">
                                <div class="font-medium">
                                    {{ $order instanceof Order ? ($order->package?->name ?? $order->order_code) : 'Pesanan' }}
                                    · {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                                </div>
                                <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $session->scheduled_at->format('d M Y, H:i') }}
                                    · {{ $order instanceof Order && $order->student !== null ? $order->student->name : '-' }}
                                </div>
                                @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ __('Alamat: :address', ['address' => $order->student_address ?: '-']) }}
                                    </div>
                                @elseif ($order instanceof Order && $order->branch !== null)
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ __('Cabang: :branch', ['branch' => $order->branch->name]) }}
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge size="sm" :color="match ($session->mentor_response) {
                                    'accepted' => 'green',
                                    'rejected' => 'red',
                                    default => 'amber',
                                }">
                                    {{ ucfirst($session->mentor_response) }}
                                </flux:badge>
                                <flux:badge size="sm" :color="match ($session->status) {
                                    'ongoing' => 'green',
                                    'departing', 'arrived' => 'blue',
                                    'rescheduled' => 'amber',
                                    default => 'zinc',
                                }">
                                    {{ ucfirst($session->status) }}
                                </flux:badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
