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
            ->orderBy('grade_level')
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
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Materi & Rapor QR') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Akses materi belajar dan rapor QR resmi setelah pembayaran tagihan terkonfirmasi lunas.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($this->paidOrders->isEmpty())
        <flux:callout variant="warning" icon="lock-closed">
            <flux:callout.heading>{{ __('Akses Terkunci') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Materi belajar dan rapor QR masih terkunci karena Anda belum memiliki pesanan berstatus lunas.') }}
            </flux:callout.text>
        </flux:callout>

        <div class="flex flex-wrap gap-3">
            <flux:button :href="route('student.invoices')" variant="primary" wire:navigate>
                {{ __('Lihat Tagihan Saya') }}
            </flux:button>
            <flux:button :href="route('booking.create')" variant="outline" wire:navigate>
                {{ __('Pesan Kelas') }}
            </flux:button>
        </div>
    @else
        <section class="space-y-3">
            <flux:heading size="lg">{{ __('Materi Belajar') }}</flux:heading>

            @if ($this->materials->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada materi belajar yang dipublikasikan untuk paket/jenjang Anda.') }}
                </flux:text>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($this->materials as $material)
                        <div
                            wire:key="student-material-{{ $material->id }}"
                            class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold">{{ $material->title }}</div>
                                <flux:badge size="sm" color="zinc">{{ $material->grade_level }}</flux:badge>
                            </div>
                            @if (filled($material->content))
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $material->content }}</p>
                            @endif
                            @if (filled($material->file_path))
                                <flux:button :href="route('student.materials.download', $material)" size="sm" variant="primary">
                                    {{ __('Unduh File Materi') }}
                                </flux:button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="space-y-3 border-t border-zinc-200 pt-6 dark:border-zinc-800">
            <flux:heading size="lg">{{ __('Rapor QR Resmi') }}</flux:heading>

            @if ($this->reports->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada rapor QR yang diterbitkan oleh mentor Anda.') }}
                </flux:text>
            @else
                <div class="space-y-4">
                    @foreach ($this->reports as $report)
                        <div
                            wire:key="student-report-{{ $report->id }}"
                            class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-5 sm:flex-row sm:items-start dark:border-zinc-800 dark:bg-zinc-900"
                        >
                            <div class="shrink-0 rounded-lg border border-zinc-200 bg-white p-2 dark:border-zinc-700">
                                {!! $this->qrSvg($report) !!}
                            </div>
                            <div class="flex-1 space-y-2">
                                <div class="font-semibold">
                                    {{ $report->order?->package?->name ?? __('Rapor Belajar') }}
                                </div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('Diterbitkan: :date', ['date' => $report->issued_at->format('d M Y, H:i')]) }}
                                    &bull; {{ __('Mentor: :name', ['name' => $report->mentor?->user?->name ?? '-']) }}
                                </div>
                                <p class="text-sm text-zinc-700 dark:text-zinc-300">{{ $report->summary }}</p>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <flux:button :href="route('student.reports.qr', $report)" size="sm" variant="primary">
                                        {{ __('Unduh QR SVG') }}
                                    </flux:button>
                                    <flux:button :href="route('reports.verify', $report->qr_token)" target="_blank" rel="noopener noreferrer" size="sm" variant="outline">
                                        {{ __('Buka Verifikasi Publik') }}
                                    </flux:button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
