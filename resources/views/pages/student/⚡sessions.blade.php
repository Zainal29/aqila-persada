<?php

use App\Models\ClassSession;
use App\Models\User;
use App\Services\StudentOperationsService;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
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
        $user = Auth::user();
        if (! $user instanceof User || ! in_array($action, ['reschedule', 'cancel', 'change_mentor'], true)) {
            return;
        }

        $session = $this->findOwnedSession($user, $sessionId);
        if (! $session instanceof ClassSession || ! in_array($session->status, ['scheduled', 'rescheduled'], true)) {
            $this->feedbackMessage = null;
            $this->feedbackError = 'Sesi tidak ditemukan atau sudah tidak dapat diubah.';

            return;
        }

        $this->resetErrorBag();
        $this->feedbackMessage = null;
        $this->feedbackError = null;
        $this->activeSessionId = $session->id;
        $this->activeAction = $action;
        $this->actionNote = '';

        $this->newScheduledAt = $action === 'reschedule'
            ? $session->scheduled_at->addDay()->format('Y-m-d\TH:i')
            : '';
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
        if (
            ! $user instanceof User
            || $this->activeSessionId === null
            || ! in_array($this->activeAction, ['reschedule', 'cancel', 'change_mentor'], true)
        ) {
            return;
        }

        $this->resetErrorBag();
        $this->feedbackMessage = null;
        $this->feedbackError = null;

        $session = $this->findOwnedSession($user, $this->activeSessionId);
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

                try {
                    $parsedScheduledAt = CarbonImmutable::parse($this->newScheduledAt);
                } catch (InvalidFormatException) {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'Format jadwal baru tidak valid.',
                    ]);
                }

                $service->rescheduleSession(
                    $user,
                    $session,
                    $parsedScheduledAt,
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

    private function findOwnedSession(User $user, int $sessionId): ?ClassSession
    {
        return ClassSession::query()
            ->whereKey($sessionId)
            ->whereHas('order', fn ($query) => $query->where('student_id', $user->id))
            ->first();
    }
};
?>

<div class="space-y-6">
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>

        <div class="relative flex flex-wrap items-center justify-between gap-5">
            <div class="max-w-2xl space-y-2">
                <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">
                    Portal Siswa
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                    {{ __('Jadwal & Sesi Belajar') }}
                </h1>
                <p class="text-sm leading-relaxed text-white/90">
                    {{ __('Kelola jadwal sesi, ubah waktu belajar, batalkan sesi, atau ajukan pergantian mentor ke Admin Pusat.') }}
                </p>
            </div>

            <a
                href="{{ route('booking.create') }}"
                wire:navigate
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-white px-4 py-2 text-sm font-bold text-deep-violet shadow-sm transition hover:bg-light-mint hover:text-[#2f6e1f]"
            >
                {{ __('Pesan Kelas') }}
            </a>
        </div>
    </section>

    <x-student-nav />

    @if ($feedbackMessage !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-persada-green/35 bg-light-mint/75 px-5 py-3.5 text-sm font-semibold text-[#2f6e1f] shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p>{{ $feedbackMessage }}</p>
        </div>
    @endif

    @if ($feedbackError !== null)
        <div class="flex items-start gap-3 rounded-2xl border border-rose-300 bg-rose-50 px-5 py-3.5 text-sm font-semibold text-rose-800 shadow-xs">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            </svg>
            <p>{{ $feedbackError }}</p>
        </div>
    @endif

    @if ($this->sessions->isEmpty())
        <div class="overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>
            <div class="space-y-3 p-8 text-center">
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">{{ __('Belum ada sesi terjadwal') }}</h2>
                <p class="mx-auto max-w-md text-sm text-ink-slate/70">
                    {{ __('Pesan paket belajar terlebih dahulu untuk melihat daftar sesi Anda.') }}
                </p>
                <div class="pt-1">
                    <a
                        href="{{ route('booking.create') }}"
                        wire:navigate
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-aqila-purple"
                    >
                        {{ __('Pesan Kelas') }}
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="space-y-3.5">
            @foreach ($this->sessions as $session)
                @php
                    $sessionStatusClasses = match ($session->status) {
                        'completed' => 'border-persada-green/35 bg-light-mint text-[#2f6e1f]',
                        'cancelled' => 'border-rose-200 bg-rose-50 text-rose-800',
                        'rescheduled' => 'border-amber-200 bg-amber-50 text-amber-800',
                        'departing', 'arrived', 'ongoing' => 'border-sky-200 bg-sky-50 text-sky-800',
                        default => 'border-muted-border bg-lavender-gray text-ink-slate/75',
                    };
                @endphp
                <div
                    wire:key="student-session-{{ $session->id }}"
                    class="space-y-4 rounded-2xl border border-muted-border bg-white p-5 shadow-xs transition hover:border-aqila-purple/35"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="font-extrabold text-ink-slate">
                                {{ $session->order?->package?->name ?? __('Paket Belajar') }}
                                - {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                            </div>
                            <div class="text-sm font-medium text-ink-slate/75">
                                {{ $session->scheduled_at->translatedFormat('d M Y, H:i') }}
                                &bull; {{ \App\Support\StatusLabel::classType($session->order?->class_type) }}
                                @if ($session->mentor?->user)
                                    &bull; {{ __('Mentor: :name', ['name' => $session->mentor->user->name]) }}
                                @endif
                            </div>
                            @if (filled($session->attendance_note))
                                <p class="text-xs text-ink-slate/65">{{ $session->attendance_note }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $sessionStatusClasses }}">
                                {{ \App\Support\StatusLabel::classSession($session->status) }}
                            </span>
                            <span class="inline-flex items-center rounded-full border border-aqila-purple/25 bg-soft-lavender px-2.5 py-0.5 text-xs font-bold text-deep-violet">
                                {{ __('Mentor: :resp', ['resp' => \App\Support\StatusLabel::mentorResponse($session->mentor_response)]) }}
                            </span>
                        </div>
                    </div>

                    @if (in_array($session->status, ['scheduled', 'rescheduled'], true))
                        <div class="flex flex-wrap gap-2 border-t border-muted-border pt-3.5">
                            <button
                                type="button"
                                wire:click="openAction({{ $session->id }}, 'reschedule')"
                                class="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-xl border border-aqila-purple/30 bg-soft-lavender/45 px-3.5 py-1.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
                            >
                                {{ __('Ubah Jadwal') }}
                            </button>
                            <button
                                type="button"
                                wire:click="openAction({{ $session->id }}, 'change_mentor')"
                                class="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-xl border border-muted-border bg-white px-3.5 py-1.5 text-xs font-bold text-ink-slate transition hover:border-aqila-purple/35 hover:bg-lavender-gray"
                            >
                                {{ __('Ajukan Ganti Mentor') }}
                            </button>
                            <button
                                type="button"
                                wire:click="openAction({{ $session->id }}, 'cancel')"
                                class="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-xl border border-transparent px-3.5 py-1.5 text-xs font-bold text-rose-700 transition hover:border-rose-200 hover:bg-rose-50"
                            >
                                {{ __('Batalkan Sesi') }}
                            </button>
                        </div>
                    @endif

                    @if ($activeSessionId === $session->id)
                        <form wire:submit="submitAction" class="space-y-4 rounded-xl border border-aqila-purple/25 bg-lavender-gray/65 p-4">
                            <div class="text-sm font-extrabold text-ink-slate">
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
                                <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                                    {{ __('Catatan: Sistem tidak menyediakan uang kembali. Untuk bantuan darurat atau penjadwalan ulang, Admin Pusat akan menindaklanjuti secara manual.') }}
                                </p>
                            @endif

                            <div class="flex flex-wrap gap-2">
                                <flux:button type="submit" size="sm" variant="primary" wire:loading.attr="disabled" class="min-h-10 cursor-pointer">
                                    {{ __('Konfirmasi') }}
                                </flux:button>
                                <flux:button type="button" size="sm" variant="ghost" wire:click="closeAction" class="min-h-10 cursor-pointer">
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