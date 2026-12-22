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
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Rapor QR Siswa') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Terbitkan laporan perkembangan belajar lengkap dengan QR verifikasi keaslian untuk pesanan yang sudah lunas.') }}
        </flux:text>
    </div>

    <x-mentor-nav />

    @php($prof = $this->profile)

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if (! $prof instanceof MentorProfile || $prof->status !== 'approved')
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('Akses Terkunci') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Penerbitan rapor QR hanya tersedia setelah profil mentor Anda disetujui Admin Pusat.') }}</flux:callout.text>
        </flux:callout>
        <div>
            <flux:button :href="route('mentor.profile')" wire:navigate variant="primary">
                {{ __('Buka Profil Mentor') }}
            </flux:button>
        </div>
    @else
        <section class="max-w-2xl rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Terbitkan Rapor Baru') }}</flux:heading>

            @if ($this->eligibleOrders->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada pesanan lunas yang ditugaskan kepada Anda.') }}
                </flux:text>
            @else
                <form wire:submit="issue" class="space-y-4">
                    <div>
                        <label for="report-order" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Pesanan Siswa') }}</label>
                        <select
                            id="report-order"
                            wire:model="orderId"
                            name="order_id"
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs focus:border-zinc-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                        >
                            <option value="">{{ __('Pilih pesanan lunas') }}</option>
                            @foreach ($this->eligibleOrders as $order)
                                <option wire:key="report-order-opt-{{ $order->id }}" value="{{ $order->id }}">
                                    {{ $order->order_code }} — {{ $order->student?->name ?? 'Siswa' }} ({{ $order->package?->name ?? $order->grade_level }})
                                </option>
                            @endforeach
                        </select>
                        @error('order_id') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="report-summary" class="mb-1.5 block text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ __('Ringkasan Perkembangan Siswa') }}</label>
                        <textarea
                            id="report-summary"
                            wire:model="summary"
                            rows="5"
                            name="summary"
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 shadow-xs focus:border-zinc-500 focus:outline-hidden dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                            placeholder="{{ __('Tuliskan capaian materi, perkembangan pemahaman, dan rekomendasi latihan lanjutan.') }}"
                        ></textarea>
                        @error('summary') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    @error('order') <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        {{ __('Terbitkan Rapor QR') }}
                    </flux:button>
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Rapor yang Sudah Diterbitkan') }}</flux:heading>

            @if ($this->reports->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada rapor QR yang diterbitkan.') }}
                </flux:text>
            @else
                <div class="space-y-4">
                    @foreach ($this->reports as $report)
                        <article wire:key="mentor-report-{{ $report->id }}" class="flex flex-col gap-4 rounded-lg border border-zinc-200 p-4 sm:flex-row sm:items-start sm:justify-between dark:border-zinc-800">
                            <div class="space-y-2">
                                <div class="font-semibold">
                                    {{ $report->order?->order_code ?? '-' }} · {{ $report->student?->name ?? 'Siswa' }}
                                </div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ $report->order?->package?->name ?? '-' }}
                                    · {{ __('Diterbitkan: :date', ['date' => $report->issued_at->format('d M Y, H:i')]) }}
                                </div>
                                <p class="whitespace-pre-line text-sm text-zinc-700 dark:text-zinc-300">{{ $report->summary }}</p>
                                <div class="flex flex-wrap gap-3 pt-1 text-sm">
                                    <a href="{{ route('student.reports.qr', $report) }}" class="font-medium text-amber-700 hover:underline dark:text-amber-400">
                                        {{ __('Unduh QR SVG') }}
                                    </a>
                                    <a href="{{ route('reports.verify', $report->qr_token) }}" target="_blank" rel="noopener" class="font-medium text-zinc-700 hover:underline dark:text-zinc-300">
                                        {{ __('Buka Verifikasi Publik') }}
                                    </a>
                                </div>
                            </div>

                            <div class="shrink-0 rounded-lg border border-zinc-200 bg-white p-2 dark:border-zinc-700">
                                {!! $this->reportQrSvg($report) !!}
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
