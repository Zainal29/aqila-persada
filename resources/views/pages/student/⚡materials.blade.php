<?php

use App\Enums\InvoiceStatus;
use App\Models\Material;
use App\Models\Order;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\ReportQrService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Materi & Rapor QR')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function paidOrders(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Order::query()
            ->where('student_id', $user->id)
            ->whereHas('latestInvoice', fn ($query) => $query->where('status', InvoiceStatus::Paid->value))
            ->get();
    }

    /**
     * @return Collection<int, Material>
     */
    #[Computed]
    public function materials(): Collection
    {
        $paidOrders = $this->paidOrders;
        if ($paidOrders->isEmpty()) {
            return new Collection;
        }

        $packageIds = $paidOrders->pluck('package_id')->unique()->values()->all();
        $gradeLevels = $paidOrders->pluck('grade_level')->unique()->values()->all();

        return Material::query()
            ->with('package')
            ->where('is_published', true)
            ->where(function ($query) use ($packageIds, $gradeLevels): void {
                $query->whereIn('package_id', $packageIds)
                    ->orWhere(function ($subQuery) use ($gradeLevels): void {
                        $subQuery->whereNull('package_id')
                            ->whereIn('grade_level', $gradeLevels);
                    });
            })
            ->orderByRaw("CASE grade_level WHEN 'TK' THEN 1 WHEN 'SD' THEN 2 WHEN 'SMP' THEN 3 WHEN 'SMA' THEN 4 ELSE 5 END")
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, StudentReport>
     */
    #[Computed]
    public function reports(): Collection
    {
        $paidOrderIds = $this->paidOrders->pluck('id')->all();
        if ($paidOrderIds === []) {
            return new Collection;
        }

        return StudentReport::query()
            ->with(['order.package', 'mentor.user'])
            ->whereIn('order_id', $paidOrderIds)
            ->latest('issued_at')
            ->get();
    }

    public function qrSvg(StudentReport $report): string
    {
        return app(ReportQrService::class)->svg($report, 160);
    }
};
?>

<div class="space-y-6">
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Siswa
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Materi & Rapor QR') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Akses materi belajar dan rapor QR resmi setelah pembayaran tagihan terkonfirmasi lunas.') }}
            </p>
        </div>
    </section>

    <x-student-nav />

    @if ($this->paidOrders->isEmpty())
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
            <div class="flex items-start gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <div class="space-y-1">
                    <h2 class="font-extrabold text-amber-950">{{ __('Akses Terkunci') }}</h2>
                    <p class="text-sm leading-relaxed text-amber-900">
                        {{ __('Materi belajar dan rapor QR masih terkunci karena Anda belum memiliki pesanan berstatus lunas.') }}
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <a
                href="{{ route('student.invoices') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
            >
                {{ __('Lihat Tagihan Saya') }}
            </a>
            <a
                href="{{ route('booking.create') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-muted-border bg-white px-5 py-2.5 text-sm font-bold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet"
            >
                {{ __('Pesan Kelas') }}
            </a>
        </div>
    @else
        <section class="space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="h-5 w-1.5 rounded-full bg-gradient-to-b from-deep-violet to-aqila-purple"></span>
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Materi Belajar') }}</h2>
            </div>

            @if ($this->materials->isEmpty())
                <div class="rounded-2xl border border-dashed border-muted-border bg-white p-6 text-center text-sm text-ink-slate/70">
                    {{ __('Belum ada materi belajar yang dipublikasikan untuk paket/jenjang Anda.') }}
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($this->materials as $material)
                        <div
                            wire:key="student-material-{{ $material->id }}"
                            class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs transition hover:border-aqila-purple/35"
                        >
                            <div class="h-1 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
                            <div class="space-y-3 p-5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="font-extrabold text-ink-slate">{{ $material->title }}</div>
                                    <span class="inline-flex shrink-0 items-center rounded-full bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                                        {{ $material->grade_level }}
                                    </span>
                                </div>
                                @if (filled($material->content))
                                    <p class="text-sm leading-relaxed text-ink-slate/75">{{ $material->content }}</p>
                                @endif
                                @if (filled($material->file_path))
                                    <a
                                        href="{{ route('student.materials.download', $material) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                                    >
                                        {{ __('Unduh File Materi') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="space-y-4 border-t border-muted-border pt-6">
            <div class="flex items-center gap-2.5">
                <span class="h-5 w-1.5 rounded-full bg-gradient-to-b from-persada-green to-aqila-purple"></span>
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Rapor QR Resmi') }}</h2>
            </div>

            @if ($this->reports->isEmpty())
                <div class="rounded-2xl border border-dashed border-muted-border bg-white p-6 text-center text-sm text-ink-slate/70">
                    {{ __('Belum ada rapor QR yang diterbitkan oleh mentor Anda.') }}
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($this->reports as $report)
                        <div
                            wire:key="student-report-{{ $report->id }}"
                            class="flex flex-col gap-5 rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35 sm:flex-row sm:items-start"
                        >
                            <div class="shrink-0 rounded-2xl border border-muted-border bg-lavender-gray/40 p-3 shadow-xs">
                                {!! $this->qrSvg($report) !!}
                            </div>
                            <div class="flex-1 space-y-2.5">
                                <div class="text-lg font-extrabold text-ink-slate">
                                    {{ $report->order?->package?->name ?? __('Rapor Belajar') }}
                                </div>
                                <div class="text-xs font-medium text-ink-slate/65">
                                    {{ __('Diterbitkan: :date', ['date' => $report->issued_at->translatedFormat('d M Y, H:i')]) }}
                                    &bull; {{ __('Mentor: :name', ['name' => $report->mentor?->user?->name ?? '-']) }}
                                </div>
                                <p class="text-sm leading-relaxed text-ink-slate/85">{{ $report->summary }}</p>
                                <div class="flex flex-wrap gap-2.5 pt-1">
                                    <a
                                        href="{{ route('student.reports.qr', $report) }}"
                                        class="inline-flex min-h-10 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                                    >
                                        {{ __('Unduh QR SVG') }}
                                    </a>
                                    <a
                                        href="{{ route('reports.verify', $report->qr_token) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-muted-border bg-white px-4 py-2 text-xs font-bold text-ink-slate transition hover:border-aqila-purple/40 hover:bg-soft-lavender/45 hover:text-deep-violet"
                                    >
                                        {{ __('Buka Verifikasi Publik') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
