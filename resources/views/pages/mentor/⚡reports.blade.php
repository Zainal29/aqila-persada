<?php

use App\Enums\InvoiceStatus;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\MentorOperationsService;
use App\Services\ReportQrService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Rapor QR Siswa')] #[Layout('layouts::public')] class extends Component
{
    public string $orderId = '';

    public string $summary = '';

    public ?string $successMessage = null;

    #[Computed]
    public function profile(): ?MentorProfile
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return MentorProfile::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function eligibleOrders(): Collection
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return new Collection;
        }

        return Order::query()
            ->with(['student', 'package'])
            ->where('mentor_id', $profile->id)
            ->whereIn('status', ['active', 'completed'])
            ->whereHas('latestInvoice', fn ($invoiceQuery) => $invoiceQuery->where('status', InvoiceStatus::Paid->value))
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, StudentReport>
     */
    #[Computed]
    public function reports(): Collection
    {
        $profile = $this->profile;
        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            return new Collection;
        }

        return StudentReport::query()
            ->with(['order.package', 'student'])
            ->where('mentor_id', $profile->id)
            ->latest('issued_at')
            ->latest('id')
            ->get();
    }

    public function reportQrSvg(StudentReport $report): string
    {
        return app(ReportQrService::class)->svg($report, 112);
    }

    public function issue(MentorOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        if ($this->orderId === '' || ! ctype_digit($this->orderId)) {
            $this->addError('order_id', 'Pilih pesanan siswa terlebih dahulu.');

            return;
        }

        $order = Order::query()->find((int) $this->orderId);
        if (! $order instanceof Order) {
            $this->addError('order_id', 'Pesanan tidak ditemukan.');

            return;
        }

        try {
            $service->issueReport($user, $order, $this->summary);
        } catch (AuthorizationException $exception) {
            $this->addError('order', $exception->getMessage());

            return;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->orderId = '';
        $this->summary = '';
        $this->successMessage = 'Rapor QR berhasil diterbitkan dan langsung tersedia di dashboard siswa.';
        unset($this->reports);
    }
};
?>

<div class="space-y-6">
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-sm sm:px-8 sm:py-8">
        <div class="relative max-w-2xl space-y-2">
            <p class="text-xs font-semibold text-light-mint">
                Portal Mentor
            </p>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Rapor QR Siswa') }}
            </h1>
            <p class="max-w-prose text-sm leading-relaxed text-white/90">
                {{ __('Terbitkan laporan perkembangan belajar lengkap dengan QR verifikasi keaslian untuk pesanan yang sudah lunas.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @php
        $prof = $this->profile;
    @endphp

    @if ($successMessage !== null)
        <x-portal.alert variant="success">
            {{ $successMessage }}
        </x-portal.alert>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <x-portal.alert variant="warning" title="{{ __('Akses Terkunci') }}">
                {{ __('Penerbitan rapor QR hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}
            </x-portal.alert>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @else
        <section class="max-w-2xl rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-4">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Terbitkan Rapor Baru') }}</h2>

                @if ($this->eligibleOrders->isEmpty())
                    <x-portal.empty-state
                        icon="file-text"
                        title="{{ __('Belum ada pesanan lunas') }}"
                        description="{{ __('Rapor QR hanya dapat diterbitkan untuk pesanan berstatus aktif atau selesai yang tagihannya sudah lunas.') }}"
                    >
                        <a
                            href="{{ route('mentor.sessions') }}"
                            wire:navigate
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2"
                        >
                            {{ __('Lihat Jadwal & Sesi') }}
                        </a>
                    </x-portal.empty-state>
                @else
                    <form wire:submit="issue" class="space-y-4">
                        <div>
                            <label for="report-order" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Pesanan Siswa') }}</label>
                            <select
                                id="report-order"
                                wire:model="orderId"
                                name="order_id"
                                class="min-h-11 w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate tabular-nums shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                            >
                                <option value="">{{ __('Pilih pesanan lunas') }}</option>
                                @foreach ($this->eligibleOrders as $order)
                                    <option wire:key="report-order-opt-{{ $order->id }}" value="{{ $order->id }}">
                                        {{ $order->order_code }} &middot; {{ $order->student?->name ?? 'Siswa' }} ({{ $order->package?->name ?? $order->grade_level }})
                                    </option>
                                @endforeach
                            </select>
                            @error('order_id') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="report-summary" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Ringkasan Perkembangan Siswa') }}</label>
                            <textarea
                                id="report-summary"
                                wire:model="summary"
                                rows="5"
                                name="summary"
                                class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm leading-relaxed text-ink-slate shadow-xs transition duration-150 focus:border-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple/30"
                                placeholder="{{ __('Tuliskan capaian materi, perkembangan pemahaman, dan rekomendasi latihan lanjutan.') }}"
                            ></textarea>
                            @error('summary') <p class="mt-1 text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        @error('order') <p class="text-sm font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="issue" class="min-h-11 cursor-pointer focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2">
                            <span wire:loading.remove wire:target="issue">{{ __('Terbitkan Rapor QR') }}</span>
                            <span wire:loading wire:target="issue">{{ __('Menerbitkan...') }}</span>
                        </flux:button>
                    </form>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-muted-border bg-white p-5 shadow-xs sm:p-6">
            <div class="space-y-4">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Rapor yang Sudah Diterbitkan') }}</h2>

                @if ($this->reports->isEmpty())
                    <x-portal.empty-state
                        icon="qr-code"
                        title="{{ __('Belum ada rapor QR') }}"
                        description="{{ __('Pilih pesanan lunas pada formulir di atas untuk menerbitkan rapor perkembangan pertama.') }}"
                    />
                @else
                    <div class="divide-y divide-muted-border border-t border-muted-border">
                        @foreach ($this->reports as $report)
                            <article wire:key="mentor-report-{{ $report->id }}" class="flex flex-col gap-4 py-5 last:pb-0 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 space-y-2">
                                    <div class="font-extrabold text-ink-slate tabular-nums">
                                        {{ $report->order?->order_code ?? '-' }} &bull; {{ $report->student?->name ?? 'Siswa' }}
                                    </div>
                                    <div class="text-xs font-medium text-ink-slate/70 tabular-nums">
                                        {{ $report->order?->package?->name ?? '-' }}
                                        &bull; {{ __('Diterbitkan: :date', ['date' => $report->issued_at->translatedFormat('d M Y, H:i')]) }}
                                    </div>
                                    <p class="max-w-prose whitespace-pre-line text-sm leading-relaxed text-ink-slate/85">{{ $report->summary }}</p>
                                    <div class="flex flex-wrap gap-2.5 pt-1">
                                        <a
                                            href="{{ route('student.reports.qr', $report) }}"
                                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-xs font-bold text-white shadow-xs transition duration-150 hover:bg-aqila-purple focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:px-3.5 sm:py-1.5"
                                        >
                                            {{ __('Unduh QR SVG') }}
                                        </a>
                                        <a
                                            href="{{ route('reports.verify', $report->qr_token) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-aqila-purple/30 bg-white px-4 py-2 text-xs font-bold text-deep-violet transition duration-150 hover:bg-soft-lavender focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-aqila-purple focus-visible:ring-offset-2 sm:min-h-9 sm:px-3.5 sm:py-1.5"
                                        >
                                            <span>{{ __('Buka Verifikasi Publik') }}</span>
                                            <x-portal.icon name="external-link" size="size-3.5" />
                                        </a>
                                    </div>
                                </div>

                                <div class="shrink-0 self-start rounded-xl border border-muted-border bg-white p-2.5">
                                    {!! $this->reportQrSvg($report) !!}
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>
