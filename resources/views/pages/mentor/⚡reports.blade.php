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
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative max-w-2xl space-y-2">
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                Portal Mentor
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ __('Rapor QR Siswa') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Terbitkan laporan perkembangan belajar lengkap dengan QR verifikasi keaslian untuk pesanan yang sudah lunas.') }}
            </p>
        </div>
    </section>

    <x-mentor-nav />

    @php
        $prof = $this->profile;
    @endphp

    @if ($successMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $successMessage }}</p>
        </div>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <div class="space-y-4">
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-amber-900 shadow-xs">
                <div class="flex items-start gap-3.5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <h2 class="font-extrabold text-amber-950">{{ __('Akses Terkunci') }}</h2>
                        <p class="text-sm leading-relaxed text-amber-900">{{ __('Penerbitan rapor QR hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</p>
                    </div>
                </div>
            </div>

            <div>
                <a
                    href="{{ route('mentor.profile') }}"
                    wire:navigate
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                >
                    {{ __('Buka Profil Mentor') }}
                </a>
            </div>
        </div>
    @else
        <section class="max-w-2xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Terbitkan Rapor Baru') }}</h2>

                @if ($this->eligibleOrders->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada pesanan lunas yang ditugaskan kepada Anda.') }}
                    </p>
                @else
                    <form wire:submit="issue" class="space-y-4">
                        <div>
                            <label for="report-order" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Pesanan Siswa') }}</label>
                            <select
                                id="report-order"
                                wire:model="orderId"
                                name="order_id"
                                class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                            >
                                <option value="">{{ __('Pilih pesanan lunas') }}</option>
                                @foreach ($this->eligibleOrders as $order)
                                    <option wire:key="report-order-opt-{{ $order->id }}" value="{{ $order->id }}">
                                        {{ $order->order_code }} — {{ $order->student?->name ?? 'Siswa' }} ({{ $order->package?->name ?? $order->grade_level }})
                                    </option>
                                @endforeach
                            </select>
                            @error('order_id') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="report-summary" class="mb-1.5 block text-sm font-semibold text-ink-slate">{{ __('Ringkasan Perkembangan Siswa') }}</label>
                            <textarea
                                id="report-summary"
                                wire:model="summary"
                                rows="5"
                                name="summary"
                                class="w-full rounded-xl border border-muted-border bg-white px-3.5 py-2.5 text-sm text-ink-slate shadow-xs transition focus:border-aqila-purple focus:outline-hidden focus:ring-2 focus:ring-aqila-purple/20"
                                placeholder="{{ __('Tuliskan capaian materi, perkembangan pemahaman, dan rekomendasi latihan lanjutan.') }}"
                            ></textarea>
                            @error('summary') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        @error('order') <p class="text-sm font-medium text-rose-600">{{ $message }}</p> @enderror

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                            {{ __('Terbitkan Rapor QR') }}
                        </flux:button>
                    </form>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Rapor yang Sudah Diterbitkan') }}</h2>

                @if ($this->reports->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada rapor QR yang diterbitkan.') }}
                    </p>
                @else
                    <div class="space-y-4">
                        @foreach ($this->reports as $report)
                            <article wire:key="mentor-report-{{ $report->id }}" class="flex flex-col gap-4 rounded-xl border border-muted-border bg-lavender-gray/55 p-4 transition hover:border-aqila-purple/35 sm:flex-row sm:items-start sm:justify-between">
                                <div class="space-y-2">
                                    <div class="font-extrabold text-ink-slate">
                                        {{ $report->order?->order_code ?? '-' }} &bull; {{ $report->student?->name ?? 'Siswa' }}
                                    </div>
                                    <div class="text-xs font-medium text-ink-slate/65">
                                        {{ $report->order?->package?->name ?? '-' }}
                                        &bull; {{ __('Diterbitkan: :date', ['date' => $report->issued_at->translatedFormat('d M Y, H:i')]) }}
                                    </div>
                                    <p class="whitespace-pre-line text-sm leading-relaxed text-ink-slate/85">{{ $report->summary }}</p>
                                    <div class="flex flex-wrap gap-2.5 pt-1">
                                        <a
                                            href="{{ route('student.reports.qr', $report) }}"
                                            class="inline-flex min-h-9 items-center justify-center rounded-xl bg-deep-violet px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                                        >
                                            {{ __('Unduh QR SVG') }}
                                        </a>
                                        <a
                                            href="{{ route('reports.verify', $report->qr_token) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex min-h-9 items-center justify-center rounded-xl border border-aqila-purple/30 bg-white px-3.5 py-1.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                                        >
                                            {{ __('Buka Verifikasi Publik') }}
                                        </a>
                                    </div>
                                </div>

                                <div class="shrink-0 self-start rounded-xl border border-muted-border bg-white p-2.5 shadow-xs">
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
