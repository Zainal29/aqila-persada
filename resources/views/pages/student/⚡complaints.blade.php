<?php

use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\User;
use App\Services\StudentOperationsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Keluhan & Bantuan')] #[Layout('layouts::public')] class extends Component
{
    public ?int $orderId = null;

    public ?int $classSessionId = null;

    public string $subject = '';

    public string $description = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        $firstOrder = $this->orders->first();
        $this->orderId = $firstOrder instanceof Order ? $firstOrder->id : null;
    }

    public function updatedOrderId(): void
    {
        $this->classSessionId = null;
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function orders(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Order::query()
            ->with('package')
            ->where('student_id', $user->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function orderSessions(): Collection
    {
        if ($this->orderId === null) {
            return new Collection;
        }

        return ClassSession::query()
            ->where('order_id', $this->orderId)
            ->orderBy('session_number')
            ->get();
    }

    /**
     * @return Collection<int, Complaint>
     */
    #[Computed]
    public function complaints(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Complaint::query()
            ->with(['order.package', 'classSession'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();
    }

    public function submit(StudentOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        $order = $this->orderId !== null ? Order::query()->find($this->orderId) : null;
        if (! $order instanceof Order) {
            $this->addError('orderId', 'Pilih pesanan terlebih dahulu.');

            return;
        }

        $session = $this->classSessionId !== null ? ClassSession::query()->find($this->classSessionId) : null;

        try {
            $service->submitComplaint($user, $order, $session, $this->subject, $this->description);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->subject = '';
        $this->description = '';
        $this->classSessionId = null;
        $this->successMessage = 'Keluhan berhasil dikirim dan akan ditinjau oleh Admin Pusat.';
        unset($this->complaints);
    }

    public function resolutionLabel(?string $action): string
    {
        return match ($action) {
            'reschedule' => 'Penjadwalan Ulang',
            'manual_admin_support' => 'Bantuan Manual Admin Pusat',
            'dismissed' => 'Ditutup / Selesai',
            default => '-',
        };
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
                {{ __('Keluhan & Bantuan Sesi') }}
            </h1>
            <p class="text-sm leading-relaxed text-white/90">
                {{ __('Laporkan kendala jadwal, kehadiran, atau pengajaran. Tindak lanjut ditangani Admin Pusat melalui penjadwalan ulang atau bantuan manual.') }}
            </p>
        </div>
    </section>

    <x-student-nav />

    @if ($successMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $successMessage }}</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Kirim Keluhan Baru') }}</h2>

                @if ($this->orders->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Anda belum memiliki pesanan untuk dilaporkan.') }}
                    </p>
                @else
                    <form wire:submit="submit" class="space-y-4">
                        <div>
                            <flux:select wire:model.live="orderId" label="{{ __('Pilih Pesanan') }}" name="order_id">
                                <option value="">{{ __('Pilih pesanan...') }}</option>
                                @foreach ($this->orders as $order)
                                    <option value="{{ $order->id }}" wire:key="comp-order-{{ $order->id }}">
                                        {{ $order->order_code }} - {{ $order->package?->name ?? 'Paket' }}
                                    </option>
                                @endforeach
                            </flux:select>
                            @error('order_id') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                            @error('orderId') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <flux:select wire:model="classSessionId" label="{{ __('Sesi Terkait (Opsional)') }}" name="class_session_id">
                                <option value="">{{ __('Tidak spesifik sesi') }}</option>
                                @foreach ($this->orderSessions as $session)
                                    <option value="{{ $session->id }}" wire:key="comp-session-{{ $session->id }}">
                                        {{ __('Sesi #:num - :date', ['num' => $session->session_number, 'date' => $session->scheduled_at->translatedFormat('d M Y, H:i')]) }}
                                    </option>
                                @endforeach
                            </flux:select>
                            @error('class_session_id') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <flux:input wire:model="subject" label="{{ __('Judul Keluhan') }}" name="subject" placeholder="{{ __('Ringkasan kendala...') }}" />
                            @error('subject') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <flux:textarea wire:model="description" rows="4" label="{{ __('Deskripsi Lengkap') }}" name="description" />
                            @error('description') <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <flux:button type="submit" variant="primary" wire:loading.attr="disabled" class="min-h-11 cursor-pointer">
                            {{ __('Kirim Keluhan') }}
                        </flux:button>
                    </form>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-persada-green via-aqila-purple to-deep-violet"></div>
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Riwayat Keluhan') }}</h2>

                @if ($this->complaints->isEmpty())
                    <p class="rounded-xl border border-dashed border-muted-border bg-lavender-gray/40 px-4 py-6 text-center text-sm text-ink-slate/70">
                        {{ __('Belum ada keluhan yang dikirim.') }}
                    </p>
                @else
                    <div class="space-y-3">
                        @foreach ($this->complaints as $complaint)
                            @php
                                $complaintBadgeClasses = match ($complaint->status) {
                                    'resolved' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                                    'reviewing' => 'border-sky-200 bg-sky-50 text-sky-800',
                                    default => 'border-amber-200 bg-amber-50 text-amber-800',
                                };
                            @endphp
                            <div
                                wire:key="student-complaint-{{ $complaint->id }}"
                                class="space-y-2 rounded-xl border border-muted-border bg-lavender-gray/60 p-4"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <span class="text-sm font-extrabold text-ink-slate">{{ $complaint->subject }}</span>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $complaintBadgeClasses }}">
                                        {{ \App\Support\StatusLabel::complaint($complaint->status) }}
                                    </span>
                                </div>
                                <p class="text-xs leading-relaxed text-ink-slate/75">{{ $complaint->description }}</p>
                                @if ($complaint->resolution_action !== null)
                                    <div class="rounded-lg border border-aqila-purple/20 bg-soft-lavender/60 px-3 py-1.5 text-xs font-bold text-deep-violet">
                                        {{ __('Tindak lanjut: :action', ['action' => $this->resolutionLabel($complaint->resolution_action)]) }}
                                    </div>
                                @endif
                                @if (filled($complaint->admin_note))
                                    <div class="text-xs text-ink-slate/75">
                                        <span class="font-bold text-ink-slate">{{ __('Catatan Admin: :note', ['note' => $complaint->admin_note]) }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
