## resources/views/layouts/public.blade.php (372-392)
```
372:
373:        <main wire:transition.navigate class="{{ request()->routeIs('home') ? 'w-full flex-1' : 'mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8' }}">
374:            {{ $slot }}
375:        </main>
376:
377:        <footer class="{{ request()->routeIs('home') ? '' : 'mt-8 ' }}border-t border-deep-violet/15 bg-ink-slate text-white">
378:            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
379:                <div class="space-y-3 sm:col-span-2">
380:                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white" wire:navigate>
381:                        <span class="flex size-9 shrink-0 items-center justify-center">
382:                            <x-app-logo-icon class="size-full scale-[1.1] object-contain" />
383:                        </span>
384:                        <span class="leading-tight">
385:                            <span class="block text-base font-extrabold tracking-tight">{{ config('app.name', 'Aqila Persada') }}</span>
386:                            <span class="block text-xs font-medium text-light-mint">Terarah &middot; Terlatih &middot; Terukur</span>
387:                        </span>
388:                    </a>
389:                    <p class="max-w-md text-sm leading-relaxed text-white/75">
390:                        Layanan bimbingan belajar tatap muka kelas reguler di cabang resmi dan privat ke rumah, dilengkapi pemantauan jadwal, kehadiran mentor, serta rapor digital ber-QR.
391:                    </p>
392:
```

## resources/views/pages/mentor/⚡branch.blade.php (105-130)
```
105:            ->get();
106:    }
107:
108:    /**
109:     * @return Collection<int, Package>
110:     */
111:    #[Computed]
112:    public function regularPackages(): Collection
113:    {
114:        return Package::query()
115:            ->where('class_type', 'reguler')
116:            ->where('is_active', true)
117:            ->orderBy('grade_level')
118:            ->orderBy('name')
119:            ->get();
120:    }
121:
122:    public function submitBranch(MentorOperationsService $service): void
123:    {
124:        $user = Auth::user();
125:        if (! $user instanceof User) {
126:            return;
127:        }
128:
129:        $this->resetErrorBag();
130:        $this->branchSuccessMessage = null;
```

## resources/views/pages/mentor/⚡branch.blade.php (318-336)
```
318:                        </div>
319:                    @endif
320:                </dl>
321:
322:                @if (is_array($branch->photos) && $branch->photos !== [])
323:                    <div class="flex flex-wrap gap-2.5 border-t border-muted-border pt-4">
324:                        @foreach ($branch->photos as $index => $photoPath)
325:                            <a
326:                                wire:key="branch-photo-{{ $index }}"
327:                                href="{{ asset('storage/'.$photoPath) }}"
328:                                target="_blank"
329:                                rel="noopener"
330:                                class="inline-flex min-h-9 items-center rounded-xl border border-aqila-purple/25 bg-soft-lavender/50 px-3.5 py-1.5 text-xs font-bold text-deep-violet transition hover:bg-soft-lavender"
331:                            >
332:                                {{ __('Foto #:num', ['num' => $index + 1]) }}
333:                            </a>
334:                        @endforeach
335:                    </div>
336:                @endif
```

## resources/views/pages/student/⚡materials.blade.php (48-72)
```
48:
49:        return Material::query()
50:            ->with('package')
51:            ->where('is_published', true)
52:            ->where(function ($query) use ($packageIds, $gradeLevels): void {
53:                $query->whereIn('package_id', $packageIds)
54:                    ->orWhere(function ($subQuery) use ($gradeLevels): void {
55:                        $subQuery->whereNull('package_id')
56:                            ->whereIn('grade_level', $gradeLevels);
57:                    });
58:            })
59:            ->orderBy('grade_level')
60:            ->orderBy('title')
61:            ->get();
62:    }
63:
64:    /**
65:     * @return Collection<int, StudentReport>
66:     */
67:    #[Computed]
68:    public function reports(): Collection
69:    {
70:        $paidOrderIds = $this->paidOrders->pluck('id')->all();
71:        if ($paidOrderIds === []) {
72:            return new Collection;
```

## resources/views/pages/⚡home.blade.php (15-40)
```
15:    /**
16:     * @return Collection<int, Package>
17:     */
18:    #[Computed]
19:    public function packages(): Collection
20:    {
21:        return Package::query()
22:            ->where('is_active', true)
23:            ->orderBy('class_type')
24:            ->orderBy('grade_level')
25:            ->orderBy('price')
26:            ->get();
27:    }
28:
29:    /**
30:     * @return Collection<int, FaqTestimonial>
31:     */
32:    #[Computed]
33:    public function testimonials(): Collection
34:    {
35:        return app(PublicContentService::class)->publishedTestimonials(6);
36:    }
37:
38:    /**
39:     * @return Collection<int, Post>
40:     */
```

## DemoSystemSeeder file refs
```
```

## composer test  

  [37;44m INFO [39;49m Configuration cache cleared successfully.  


  ............................................................................................................................................................................................................
  .......................................................................

  ──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────── Laravel  
    PASS   ......................................................................................................................................................................................... 275 files  

Note: Using configuration file D:\aqila-persada\phpstan.neon.
   0/235 [>---------------------------]   0%[1G[2K 235/235 [============================] 100%


 [OK] No errors                                                                                                         


  [30;42;1m PASS [39;49;22m[39m Tests\Unit\DistanceServiceTest[39m
  [32;1m✓[39;22m[90m [39m[90mit returns zero distance and fee for identical coordinates[39m[90m                                                                                                                                          [39m [90m1.08s[39m  
  [32;1m✓[39;22m[90m [39m[90mit applies default 1.3 correction factor when settings are absent[39m[90m                                                                                                                                   [39m [90m0.09s[39m  
  [32;1m✓[39;22m[90m [39m[90mit reads correction factor, rate per km, and free radius from settings table[39m[90m                                                                                                                        [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit charges zero fee when corrected distance is within free radius[39m[90m                                                                                                                                   [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rounds billable_km up and avoids floating-point drift on exact free radius boundaries[39m[90m                                                                                                            [39m [90m0.09s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Unit\ExampleTest[39m
  [32;1m✓[39;22m[90m [39m[90mthat true is true[39m[90m                                                                                                                                                                                   [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminCmsTest[39m
  [32;1m✓[39;22m[90m [39m[90mit restricts website content resources strictly to owner and active content staff[39m[90m                                                                                                                   [39m [90m1.90s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows content staff to create and update posts with auto-slug and public thumbnail[39m[90m                                                                                                              [39m [90m0.74s[39m  
  [32;1m✓[39;22m[90m [39m[90mit manages site pages, FAQs/testimonials, and announcements[39m[90m                                                                                                                                         [39m [90m1.03s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminDashboardAndPublicContentTest[39m
  [32;1m✓[39;22m[90m [39m[90mit runs DatabaseSeeder idempotently and seeds roles and foundation settings[39m[90m                                                                                                                         [39m [90m0.21s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces role visibility on admin dashboard widgets and removes FilamentInfoWidget[39m[90m                                                                                                               [39m [90m0.76s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders accurate metrics and recent activity rows in dashboard widgets[39m[90m                                                                                                                           [39m [90m0.25s[39m  
  [32;1m✓[39;22m[90m [39m[90mit filters public CMS content accurately via model scopes and PublicContentService[39m[90m                                                                                                                  [39m [90m0.14s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminOperationsTest[39m
  [32;1m✓[39;22m[90m [39m[90mit enforces role-based HTTP access for daily operations resources[39m[90m                                                                                                                                   [39m [90m0.87s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles complaint review and reschedule or manual resolution workflows[39m[90m                                                                                                                           [39m [90m0.44s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows owner to manage materials with private disk uploads while staff is read-only[39m[90m                                                                                                              [39m [90m0.50s[39m  
  [32;1m✓[39;22m[90m [39m[90mit displays student reports read-only for owner and staff[39m[90m                                                                                                                                           [39m [90m0.26s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminSystemTest[39m
  [32;1m✓[39;22m[90m [39m[90mit enforces role-based HTTP access for orders, sessions, and admin system resources[39m[90m                                                                                                                 [39m [90m1.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit displays orders and class sessions read-only with formatted currency and duration flags[39m[90m                                                                                                          [39m [90m0.25s[39m  
  [32;1m✓[39;22m[90m [39m[90mit manages user blocking, unblocking, and role updates with activity logs and self-lockout protection[39m[90m                                                                                               [39m [90m0.61s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows owner to create and update notification templates[39m[90m                                                                                                                                         [39m [90m0.39s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminVerificationTest[39m
  [32;1m✓[39;22m[90m [39m[90mit allows owner to approve and reject pending mentor profiles via Filament actions[39m[90m                                                                                                                  [39m [90m0.45s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects approving a pending mentor whose user account is blocked[39m[90m                                                                                                                                 [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit serves mentor private documents with authorization, nosniff, and path traversal protection[39m[90m                                                                                                       [39m [90m0.20s[39m  
  [32;1m✓[39;22m[90m [39m[90mit manages full branch verification lifecycle and auto-closes classes on revoke[39m[90m                                                                                                                     [39m [90m0.84s[39m  
  [32;1m✓[39;22m[90m [39m[90mit validates branch class capacity and parent branch approval before approving, rejecting, or closing[39m[90m                                                                                               [39m [90m0.57s[39m  
  [32;1m✓[39;22m[90m [39m[90mit requires manual confirmation for duplicate affiliate accounts and handles reject, block, and unblock[39m[90m                                                                                             [39m [90m0.84s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces read-only access for staf_jaga and blocks unauthorized roles across verification resources[39m[90m                                                                                              [39m [90m0.56s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\AuthenticationTest[39m
  [32;1m✓[39;22m[90m [39m[90mlogin screen can be rendered[39m[90m                                                                                                                                                                        [39m [90m0.17s[39m  
  [32;1m✓[39;22m[90m [39m[90musers can authenticate using the login screen[39m[90m                                                                                                                                                       [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90musers can not authenticate with invalid password[39m[90m                                                                                                                                                    [39m [90m0.31s[39m  
  [32;1m✓[39;22m[90m [39m[90musers with two factor enabled are redirected to two factor challenge[39m[90m                                                                                                                                [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90musers can logout[39m[90m                                                                                                                                                                                    [39m [90m0.14s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\EmailVerificationTest[39m
  [32;1m✓[39;22m[90m [39m[90memail verification screen can be rendered[39m[90m                                                                                                                                                           [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90munverified users are redirected to the email verification prompt[39m[90m                                                                                                                                    [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90memail can be verified[39m[90m                                                                                                                                                                               [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90memail is not verified with invalid hash[39m[90m                                                                                                                                                             [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90malready verified user visiting verification link is redirected without firing event again[39m[90m                                                                                                           [39m [90m0.10s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\PasswordConfirmationTest[39m
  [32;1m✓[39;22m[90m [39m[90mconfirm password screen can be rendered[39m[90m                                                                                                                                                             [39m [90m0.16s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\PasswordResetTest[39m
  [32;1m✓[39;22m[90m [39m[90mreset password link screen can be rendered[39m[90m                                                                                                                                                          [39m [90m0.18s[39m  
  [32;1m✓[39;22m[90m [39m[90mreset password link can be requested[39m[90m                                                                                                                                                                [39m [90m0.38s[39m  
  [32;1m✓[39;22m[90m [39m[90mreset password screen can be rendered[39m[90m                                                                                                                                                               [39m [90m0.32s[39m  
  [32;1m✓[39;22m[90m [39m[90mpassword can be reset with valid token[39m[90m                                                                                                                                                              [39m [90m0.41s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\RegistrationTest[39m
  [32;1m✓[39;22m[90m [39m[90mregistration screen can be rendered[39m[90m                                                                                                                                                                 [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90mnew users can register[39m[90m                                                                                                                                                                              [39m [90m0.45s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\TwoFactorChallengeTest[39m
  [32;1m✓[39;22m[90m [39m[90mtwo factor challenge redirects to login when not authenticated[39m[90m                                                                                                                                      [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mtwo factor challenge can be rendered[39m[90m                                                                                                                                                                [39m [90m0.12s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\BookingPageTest[39m
  [32;1m✓[39;22m[90m [39m[90mit saves guest choices to booking draft session and restores them on revisit[39m[90m                                                                                                                        [39m [90m0.33s[39m  
  [32;1m✓[39;22m[90m [39m[90mit preserves booking draft and redirects back to booking page after Fortify email login[39m[90m                                                                                                             [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows authenticated user to book a regular package via Livewire and clears draft[39m[90m                                                                                                                [39m [90m0.30s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows authenticated user to book a private package with server-computed distance fee[39m[90m                                                                                                            [39m [90m0.28s[39m  
  [32;1m✓[39;22m[90m [39m[90mit shows temporary hold warning when account is blocked or reaches open invoice limit[39m[90m                                                                                                               [39m [90m0.16s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\BookingServiceTest[39m
  [32;1m✓[39;22m[90m [39m[90mit creates a regular booking atomically, ignores tampered prices, increments seat, creates weekly sessions, and normalizes phone_wa[39m[90m                                                                 [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects regular booking when class capacity is full[39m[90m                                                                                                                                              [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mit calculates private booking distance from selected mentor coordinates and falls back to central branch[39m[90m                                                                                            [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit blocks booking for blocked accounts and when open invoice limit is reached[39m[90m                                                                                                                       [39m [90m0.15s[39m  
  [32;1m✓[39;22m[90m [39m[90mit validates affiliate codes and rejects self-referrals or unapproved codes[39m[90m                                                                                                                         [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects invalid Indonesian WhatsApp numbers[39m[90m                                                                                                                                                      [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces InvoicePolicy and OrderPolicy private address visibility rules[39m[90m                                                                                                                          [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects private booking when student location exceeds mentor service radius[39m[90m                                                                                                                      [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit matches approved affiliate codes case-insensitively with surrounding whitespace[39m[90m                                                                                                                  [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces StudentReportPolicy create rules for approved mentors and owner[39m[90m                                                                                                                         [39m [90m0.12s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\DashboardTest[39m
  [32;1m✓[39;22m[90m [39m[90mguests are redirected to the login page[39m[90m                                                                                                                                                             [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mauthenticated users can visit the dashboard[39m[90m                                                                                                                                                        [39m [90m11.32s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ExampleTest[39m
  [32;1m✓[39;22m[90m [39m[90mreturns a successful response[39m[90m                                                                                                                                                                       [39m [90m0.18s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ExpireInvoicesCommandTest[39m
  [32;1m✓[39;22m[90m [39m[90mit expires overdue pending invoices, releases seats, cancels sessions, increments unpaid_fail_count, and skips paused waiting_verification invoices[39m[90m                                                 [39m [90m0.19s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\FinancePayoutTest[39m
  [32;1m✓[39;22m[90m [39m[90mit redirects /afiliator portal appropriately for guests and authenticated users[39m[90m                                                                                                                     [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces role-based access for finance payout resources in Filament[39m[90m                                                                                                                              [39m [90m0.64s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles affiliate commission eligible, pay, cancel, and blocks invalid transitions via Filament and service[39m[90m                                                                                      [39m [90m0.75s[39m  
  [32;1m✓[39;22m[90m [39m[90mit creates mentor payouts with validation, handles hold/release/pay workflow, and secures private proof[39m[90m                                                                                             [39m [90m0.81s[39m  

Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 655360 bytes) in D:\aqila-persada\vendor\laravel\framework\src\Illuminate\View\Compilers\BladeCompiler.php on line 802
Fatal error: Premature end of PHP process when running P\Tests\Feature\GoogleAuthTest::__pest_evaluable_it_links_Google_account_to_existing_user_by_email_and_blocks_login_for_blocked_users.
PHP Fatal error:  Allowed memory size of 134217728 bytes exhausted (tried to allocate 655360 bytes) in D:\aqila-persada\vendor\laravel\framework\src\Illuminate\View\Compilers\BladeCompiler.php on line 802
Script @php -d memory_limit=1G artisan test handling the test event returned with error code 2
