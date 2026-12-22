<?php

use App\Models\ClassSession;
use App\Models\User;
use App\Services\StudentOperationsService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Jadwal & Sesi')] #[Layout('layouts::public')] class extends Component
{
    public ?int $activeSessionId = null;

    public string $activeAction = '';

    public string $newScheduledAt = '';

    public string $actionNote = '';

    public ?string $feedbackMessage = null;

    public ?string $feedbackError = null;

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return ClassSession::query()
            ->with(['order.package', 'order.latestInvoice', 'mentor.user'])
            ->whereHas('order', fn ($query) => $query->where('student_id', $user->id))
            ->orderBy('scheduled_at')
            ->get();
    }

    public function openAction(int $sessionId, string $action): void
    {
        if (! in_array($action, ['reschedule', 'cancel', 'change_mentor'], true)) {
            return;
        }

        $this->resetErrorBag();
        $this->feedbackMessage = null;
        $this->feedbackError = null;
        $this->activeSessionId = $sessionId;
        $this->activeAction = $action;
        $this->actionNote = '';

        if ($action === 'reschedule') {
            $session = ClassSession::query()->find($sessionId);
            $this->newScheduledAt = $session instanceof ClassSession
                ? $session->scheduled_at->addDay()->format('Y-m-d\TH:i')
                : now()->addDays(2)->format('Y-m-d\TH:i');
        } else {
            $this->newScheduledAt = '';
        }
    }

    public function closeAction(): void
    {
        $this->activeSessionId = null;
        $this->activeAction = '';
        $this->newScheduledAt = '';
        $this->actionNote = '';
        $this->resetErrorBag();
    }

    public function submitAction(StudentOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User || $this->activeSessionId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->feedbackMessage = null;
        $this->feedbackError = null;

        $session = ClassSession::query()->find($this->activeSessionId);
        if (! $session instanceof ClassSession) {
            $this->feedbackError = 'Sesi tidak ditemukan.';

            return;
        }

        try {
            if ($this->activeAction === 'reschedule') {
                if (trim($this->newScheduledAt) === '') {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'Jadwal baru wajib dipilih.',
                    ]);
                }

                $service->rescheduleSession(
                    $user,
                    $session,
                    CarbonImmutable::parse($this->newScheduledAt),
                    $this->actionNote,
                );
                $this->feedbackMessage = 'Jadwal sesi berhasil diperbarui. Status direset agar mentor mengonfirmasi ulang.';
            } elseif ($this->activeAction === 'cancel') {
                $service->cancelSession($user, $session, $this->actionNote);
                $this->feedbackMessage = 'Sesi dibatalkan. Penjadwalan ulang atau bantuan darurat ditangani Admin Pusat (tanpa uang kembali di dalam sistem).';
            } elseif ($this->activeAction === 'change_mentor') {
                $service->requestMentorChange($user, $session, $this->actionNote);
                $this->feedbackMessage = 'Permintaan ganti mentor telah dikirim ke Admin Pusat untuk ditinjau.';
            }
        } catch (ValidationException $exception) {
            $this->feedbackError = collect($exception->errors())->flatten()->implode(' ');

            return;
        }

        $this->closeAction();
        unset($this->sessions);
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Jadwal & Sesi Belajar') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Kelola jadwal sesi, ubah waktu belajar, batalkan sesi, atau ajukan pergantian mentor ke Admin Pusat.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($feedbackMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $feedbackMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($feedbackError !== null)
        <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.text>{{ $feedbackError }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($this->sessions->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Belum ada sesi terjadwal') }}</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Pesan paket belajar terlebih dahulu untuk melihat daftar sesi Anda.') }}
            </flux:text>
            <flux:button :href="route('booking.create')" variant="primary" wire:navigate>
                {{ __('Pesan Kelas') }}
            </flux:button>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->sessions as $session)
                <div
                    wire:key="student-session-{{ $session->id }}"
                    class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $session->order?->package?->name ?? __('Paket Belajar') }}
                                - {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $session->scheduled_at->format('d M Y, H:i') }}
                                &bull; {{ ucfirst($session->order?->class_type ?? '-') }}
                                @if ($session->mentor?->user)
                                    &bull; {{ __('Mentor: :name', ['name' => $session->mentor->user->name]) }}
                                @endif
                            </div>
                            @if (filled($session->attendance_note))
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $session->attendance_note }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <flux:badge size="sm" :color="match ($session->status) {
                                'completed' => 'green',
                                'cancelled' => 'red',
                                'rescheduled' => 'amber',
                                'departing', 'arrived', 'ongoing' => 'blue',
                                default => 'zinc',
                            }">
                                {{ ucfirst($session->status) }}
                            </flux:badge>
                            <flux:badge size="sm" color="zinc">
                                {{ __('Mentor: :resp', ['resp' => ucfirst($session->mentor_response)]) }}
                            </flux:badge>
                        </div>
                    </div>

                    @if (in_array($session->status, ['scheduled', 'rescheduled'], true))
                        <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                            <flux:button size="sm" variant="outline" wire:click="openAction({{ $session->id }}, 'reschedule')">
                                {{ __('Ubah Jadwal') }}
                            </flux:button>
                            <flux:button size="sm" variant="outline" wire:click="openAction({{ $session->id }}, 'change_mentor')">
                                {{ __('Ajukan Ganti Mentor') }}
                            </flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="openAction({{ $session->id }}, 'cancel')">
                                {{ __('Batalkan Sesi') }}
                            </flux:button>
                        </div>
                    @endif

                    @if ($activeSessionId === $session->id)
                        <form wire:submit="submitAction" class="space-y-3 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <div class="font-medium text-sm">
                                @if ($activeAction === 'reschedule')
                                    {{ __('Ubah Jadwal Sesi') }}
                                @elseif ($activeAction === 'cancel')
                                    {{ __('Batalkan Sesi (Tanpa Uang Kembali)') }}
                                @else
                                    {{ __('Ajukan Pergantian Mentor ke Admin Pusat') }}
                                @endif
                            </div>

                            @if ($activeAction === 'reschedule')
                                <flux:input
                                    wire:model="newScheduledAt"
                                    type="datetime-local"
                                    label="{{ __('Jadwal Baru') }}"
                                />
                            @endif

                            <flux:textarea
                                wire:model="actionNote"
                                rows="2"
                                label="{{ $activeAction === 'reschedule' ? __('Catatan (Opsional)') : __('Alasan (Wajib)') }}"
                            />

                            @if ($activeAction === 'cancel')
                                <p class="text-xs text-amber-700 dark:text-amber-400">
                                    {{ __('Catatan: Sistem tidak menyediakan uang kembali. Untuk bantuan darurat atau penjadwalan ulang, Admin Pusat akan menindaklanjuti secara manual.') }}
                                </p>
                            @endif

                            <div class="flex flex-wrap gap-2">
                                <flux:button type="submit" size="sm" variant="primary" wire:loading.attr="disabled">
                                    {{ __('Konfirmasi') }}
                                </flux:button>
                                <flux:button type="button" size="sm" variant="ghost" wire:click="closeAction">
                                    {{ __('Batal') }}
                                </flux:button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
