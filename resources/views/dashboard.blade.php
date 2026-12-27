@php
    $user = auth()->user();
    $isBlocked = $user !== null && $user->isBlocked();
    $isAdmin = $user !== null && ! $isBlocked && $user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten']);
    $isMentor = $user !== null && ! $isBlocked && ! $isAdmin && ($user->hasRole('mentor') || $user->mentorProfile()->exists());
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-5 py-4">
        @if ($isBlocked)
            <div class="rounded-2xl border border-rose-300 bg-rose-50 px-6 py-5 text-sm text-rose-900 shadow-xs">
                <h1 class="text-lg font-extrabold text-rose-950">Akun ini sedang diblokir.</h1>
                @if (filled($user->blocked_reason))
                    <p class="mt-2 text-rose-800">Alasan: {{ $user->blocked_reason }}</p>
                @endif
                <p class="mt-3 text-rose-800/90">
                    Hubungi admin Aqila Persada jika memerlukan klarifikasi atau pengaktifan ulang akun.
                </p>
            </div>
        @else
            <div class="rounded-2xl border border-muted-border bg-white px-6 py-5 shadow-xs">
                <h1 class="text-lg font-extrabold text-ink-slate">Mengalihkan ke portal akun...</h1>
                <div class="mt-4 flex flex-wrap gap-2.5">
                    @if ($isAdmin)
                        <a href="{{ url('/admin') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition hover:bg-aqila-purple">
                            {{ __('Panel Admin') }}
                        </a>
                    @elseif ($isMentor)
                        <a href="{{ route('mentor.dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition hover:bg-aqila-purple">
                            {{ __('Portal Mentor') }}
                        </a>
                    @else
                        <a href="{{ route('student.dashboard') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center rounded-xl bg-deep-violet px-4 py-2 text-sm font-bold text-white transition hover:bg-aqila-purple">
                            {{ __('Area Siswa') }}
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-layouts::app>