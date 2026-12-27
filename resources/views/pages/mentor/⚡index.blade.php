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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Portal Mentor') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Kelola profil mengajar, jadwal sesi, cabang mandiri, rapor QR, dan pencairan honor.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @if (session('warning'))
        <div class="flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-3.5 text-sm font-semibold text-amber-900 shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <p>{{ session('warning') }}</p>
        </div>
    @endif

    @php
        $user = Auth::user();
        $prof = $this->profile;
        $branch = $prof?->branch;
    @endphp

    @if ($user instanceof User && $user->isBlocked())
        <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="font-extrabold text-rose-950">{{ __('Akun Sedang Diblokir') }}</h2>
                    <p class="text-sm leading-relaxed text-rose-800">{{ __('Hubungi Admin Pusat untuk informasi lebih lanjut mengenai status akun Anda.') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if ($prof === null)
        <div class="space-y-4">
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Belum Terdaftar sebagai Mentor') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">
                            {{ __('Lengkapi profil, koordinat domisili, serta dokumen CV dan sertifikat untuk mengajukan diri sebagai mentor.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Daftar Jadi Mentor') }}
                </a>
            </div>
        </div>
    @elseif ($prof->status === 'pending')
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="font-extrabold text-amber-950">{{ __('Pengajuan Menunggu Verifikasi Admin Pusat') }}</h2>
                    <p class="text-sm leading-relaxed text-amber-900">
                        {{ __('Profil mentor Anda sedang diperiksa. Anda dapat melihat status dokumen di halaman Profil & Dokumen.') }}
                    </p>
                </div>
            </div>
        </div>
    @elseif ($prof->status === 'rejected')
        <div class="space-y-4">
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-rose-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-rose-950">{{ __('Pengajuan Mentor Ditolak') }}</h2>
                        <p class="text-sm leading-relaxed text-rose-800">
                            {{ $prof->rejection_reason ?: __('Silakan perbaiki data profil atau dokumen Anda dan ajukan ulang.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Perbaiki & Ajukan Ulang') }}
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-amber-800">
                    {{ __('Menunggu Konfirmasi') }}
                </span>
                <div class="mt-3 text-2xl font-extrabold tabular-nums text-amber-700">{{ $this->stats['pending_response'] }}</div>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-aqila-purple/25 bg-soft-lavender px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-deep-violet">
                    {{ __('Sesi Aktif') }}
                </span>
                <div class="mt-3 text-2xl font-extrabold tabular-nums text-deep-violet">{{ $this->stats['active_sessions'] }}</div>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full bg-lavender-gray px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-ink-slate/75">
                    {{ __('Status Cabang Mandiri') }}
                </span>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if ($branch instanceof Branch)
                        @php
                            $branchBadgeClasses = match ($branch->status) {
                                'approved' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                'survey' => 'border-sky-200 bg-sky-50 text-sky-800',
                                'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
                                'revoked' => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                                default => 'border-amber-200 bg-amber-50 text-amber-800',
                            };
                        @endphp
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $branchBadgeClasses }}">
                            {{ \App\Support\StatusLabel::branch($branch->status) }}
                        </span>
                        @if ($branch->purple_verified_at !== null)
                            <span class="inline-flex items-center rounded-full border border-aqila-purple/30 bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                                {{ __('Ungu') }}
                            </span>
                        @endif
                    @else
                        <span class="text-sm font-bold text-ink-slate/65">{{ __('Belum Diajukan') }}</span>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs">
                <span class="inline-flex items-center rounded-full border border-persada-green/35 bg-light-mint px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-[#2f6e1f]">
                    {{ __('Honor Dibayar') }}
                </span>
                <div class="mt-3 text-xl font-extrabold tabular-nums text-[#2f6e1f]">
                    Rp {{ number_format($this->stats['paid_payout'], 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs font-medium text-ink-slate/65">
                    {{ __('Menunggu/Ditahan: Rp :amount', ['amount' => number_format($this->stats['unpaid_payout'], 0, ',', '.')]) }}
                </div>
            </div>
        </div>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Jadwal Sesi Terdekat') }}</h2>
                    <a
                        href="{{ route('mentor.sessions') }}"
                        wire:navigate
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-aqila-purple/30 bg-soft-lavender/45 px-3.5 py-1.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                    >
                        {{ __('Kelola Semua Sesi') }}
                    </a>
                </div>

                @if ($this->upcomingSessions->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada sesi aktif yang ditugaskan kepada Anda.') }}
                    </p>
                @else
                    <div class="space-y-3">
                        @foreach ($this->upcomingSessions as $session)
                            @php
                                $order = $session->order;
                                $mentorRespClasses = match ($session->mentor_response) {
                                    'accepted' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                    'rejected' => 'border-rose-200 bg-rose-50 text-rose-800',
                                    default => 'border-amber-200 bg-amber-50 text-amber-800',
                                };
                                $sessionStatusClasses = match ($session->status) {
                                    'ongoing' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                    'departing', 'arrived' => 'border-sky-200 bg-sky-50 text-sky-800',
                                    'rescheduled' => 'border-amber-200 bg-amber-50 text-amber-800',
                                    default => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                                };
                            @endphp
                            <div
                                wire:key="mentor-upcoming-{{ $session->id }}"
                                class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-muted-border bg-lavender-gray/60 p-4 transition hover:border-aqila-purple/35"
                            >
                                <div class="space-y-1">
                                    <div class="font-extrabold text-ink-slate">
                                        {{ $order instanceof Order ? ($order->package?->name ?? $order->order_code) : 'Pesanan' }}
                                        &bull; {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                                    </div>
                                    <div class="text-sm font-medium text-ink-slate/75">
                                        {{ $session->scheduled_at->translatedFormat('d M Y, H:i') }}
                                        &bull; {{ $order instanceof Order && $order->student !== null ? $order->student->name : '-' }}
                                    </div>
                                    @if ($order instanceof Order && $order->class_type === 'privat' && $user instanceof User && $user->can('viewPrivateAddress', $order))
                                        <div class="text-xs text-ink-slate/65">
                                            {{ __('Alamat: :address', ['address' => $order->student_address ?: '-']) }}
                                        </div>
                                    @elseif ($order instanceof Order && $order->branch !== null)
                                        <div class="text-xs text-ink-slate/65">
                                            {{ __('Cabang: :branch', ['branch' => $order->branch->name]) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $mentorRespClasses }}">
                                        {{ \App\Support\StatusLabel::mentorResponse($session->mentor_response) }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $sessionStatusClasses }}">
                                        {{ \App\Support\StatusLabel::classSession($session->status) }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
