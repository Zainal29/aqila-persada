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
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Keluhan & Bantuan Sesi') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Laporkan kendala jadwal, kehadiran, atau pengajaran. Tindak lanjut ditangani Admin Pusat melalui penjadwalan ulang atau bantuan manual.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Kirim Keluhan Baru') }}</flux:heading>

            @if ($this->orders->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Anda belum memiliki pesanan untuk dilaporkan.') }}
                </flux:text>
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
                        @error('order_id') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('orderId') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:select wire:model="classSessionId" label="{{ __('Sesi Terkait (Opsional)') }}" name="class_session_id">
                            <option value="">{{ __('Tidak spesifik sesi') }}</option>
                            @foreach ($this->orderSessions as $session)
                                <option value="{{ $session->id }}" wire:key="comp-session-{{ $session->id }}">
                                    {{ __('Sesi #:num - :date', ['num' => $session->session_number, 'date' => $session->scheduled_at->format('d M Y, H:i')]) }}
                                </option>
                            @endforeach
                        </flux:select>
                        @error('class_session_id') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="subject" label="{{ __('Judul Keluhan') }}" name="subject" placeholder="{{ __('Ringkasan kendala...') }}" />
                        @error('subject') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:textarea wire:model="description" rows="4" label="{{ __('Deskripsi Lengkap') }}" name="description" />
                        @error('description') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        {{ __('Kirim Keluhan') }}
                    </flux:button>
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Riwayat Keluhan') }}</flux:heading>

            @if ($this->complaints->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada keluhan yang dikirim.') }}
                </flux:text>
            @else
                <div class="space-y-3">
                    @foreach ($this->complaints as $complaint)
                        <div
                            wire:key="student-complaint-{{ $complaint->id }}"
                            class="rounded-lg border border-zinc-200 p-4 space-y-2 dark:border-zinc-800"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <span class="font-semibold text-sm">{{ $complaint->subject }}</span>
                                <flux:badge size="sm" :color="match ($complaint->status) {
                                    'resolved' => 'green',
                                    'reviewing' => 'blue',
                                    default => 'amber',
                                }">
                                    {{ ucfirst($complaint->status) }}
                                </flux:badge>
                            </div>
                            <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $complaint->description }}</p>
                            @if ($complaint->resolution_action !== null)
                                <div class="text-xs font-medium text-zinc-800 dark:text-zinc-200">
                                    {{ __('Tindak lanjut: :action', ['action' => $this->resolutionLabel($complaint->resolution_action)]) }}
                                </div>
                            @endif
                            @if (filled($complaint->admin_note))
                                <div class="text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ __('Catatan Admin: :note', ['note' => $complaint->admin_note]) }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
