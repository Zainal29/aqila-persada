# Hasil Patch Warning Banner & Test

## Patch Status
SKIP: app/Http/Middleware/EnsureStudentPortalAccess.php (sudah ada)
SKIP: bootstrap/app.php
SKIP: routes/web.php
SKIP: resources/views/layouts/public.blade.php
SKIP: tests/Feature/RoleDashboardAndNavigationTest.php

## student-nav.blade.php
blade
@php
    $links = [
        ['label' => 'Ringkasan', 'route' => 'student.dashboard'],
        ['label' => 'Jadwal & Sesi', 'route' => 'student.sessions'],
        ['label' => 'Lacak Mentor', 'route' => 'student.tracking'],
        ['label' => 'Tagihan', 'route' => 'student.invoices'],
        ['label' => 'Materi & Rapor', 'route' => 'student.materials'],
        ['label' => 'Keluhan', 'route' => 'student.complaints'],
        ['label' => 'Afiliator', 'route' => 'student.affiliate'],
    ];
@endphp

<nav aria-label="{{ __('Menu Dashboard Siswa') }}" class="flex flex-wrap gap-2 rounded-2xl border border-muted-border bg-white p-2 shadow-xs">
    @foreach ($links as $link)
        @php
            $active = request()->routeIs($link['route']);
        @endphp
        <a
            href="{{ route($link['route']) }}"
            wire:navigate
            @class([
                'inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition',
                'bg-deep-violet text-white shadow-xs shadow-deep-violet/20' => $active,
                'border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet' => ! $active,
            ])
            @if ($active) aria-current="page" @endif
        >
            {{ __($link['label']) }}
        </a>
    @endforeach
</nav>


## view:clear

   INFO  Compiled views cleared successfully.
exit_code=0

## composer test

   INFO  Configuration cache cleared successfully.  


  ............................................................................................................................................................................................................
  ..........................................................................

  ──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────── Laravel  
    PASS   ......................................................................................................................................................................................... 278 files  

composer.bat : Note: Using configuration file D:\aqila-persada\phpstan.neon.
At line:1 char:13
+ $testOut = (& composer test 2>&1 | Out-String).TrimEnd()
+             ~~~~~~~~~~~~~~~~~~~~
    + CategoryInfo          : NotSpecified: (Note: Using con...a\phpstan.neon.:String) [], RemoteException
    + FullyQualifiedErrorId : NativeCommandError
 
   0/238 [>---------------------------]   0%[1G[2K 238/238 [============================] 100%


 [OK] No errors                                                                                                         


   PASS  Tests\Unit\DistanceServiceTest
  ✓ it returns zero distance and fee for identical coordinates                                                                                                                                           1.08s  
  ✓ it applies default 1.3 correction factor when settings are absent                                                                                                                                    0.10s  
  ✓ it reads correction factor, rate per km, and free radius from settings table                                                                                                                         0.10s  
  ✓ it charges zero fee when corrected distance is within free radius                                                                                                                                    0.09s  
  ✓ it rounds billable_km up and avoids floating-point drift on exact free radius boundaries                                                                                                             0.09s  

   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                                                                                                                                                                    0.01s  

   PASS  Tests\Feature\AdminCmsTest
  ✓ it restricts website content resources strictly to owner and active content staff                                                                                                                   14.37s  
  ✓ it allows content staff to create and update posts with auto-slug and public thumbnail                                                                                                               0.79s  
  ✓ it manages site pages, FAQs/testimonials, and announcements                                                                                                                                          0.71s  

   PASS  Tests\Feature\AdminDashboardAndPublicContentTest
  ✓ it runs DatabaseSeeder idempotently and seeds roles and foundation settings                                                                                                                          0.15s  
  ✓ it enforces role visibility on admin dashboard widgets and removes FilamentInfoWidget                                                                                                                1.61s  
  ✓ it renders accurate metrics and recent activity rows in dashboard widgets                                                                                                                            0.23s  
  ✓ it filters public CMS content accurately via model scopes and PublicContentService                                                                                                                   0.15s  

   PASS  Tests\Feature\AdminOperationsTest
  ✓ it enforces role-based HTTP access for daily operations resources                                                                                                                                    0.86s  
  ✓ it handles complaint review and reschedule or manual resolution workflows                                                                                                                            1.70s  
  ✓ it allows owner to manage materials with private disk uploads while staff is read-only                                                                                                               0.51s  
  ✓ it displays student reports read-only for owner and staff                                                                                                                                            0.24s  

   PASS  Tests\Feature\AdminSystemTest
  ✓ it enforces role-based HTTP access for orders, sessions, and admin system resources                                                                                                                  1.15s  
  ✓ it displays orders and class sessions read-only with formatted currency and duration flags                                                                                                           0.25s  
  ✓ it manages user blocking, unblocking, and role updates with activity logs and self-lockout protection                                                                                                0.68s  
  ✓ it allows owner to create and update notification templates                                                                                                                                          0.34s  

   PASS  Tests\Feature\AdminVerificationTest
  ✓ it allows owner to approve and reject pending mentor profiles via Filament actions                                                                                                                   0.31s  
  ✓ it rejects approving a pending mentor whose user account is blocked                                                                                                                                  0.11s  
  ✓ it serves mentor private documents with authorization, nosniff, and path traversal protection                                                                                                        0.18s  
  ✓ it manages full branch verification lifecycle and auto-closes classes on revoke                                                                                                                      0.90s  
  ✓ it validates branch class capacity and parent branch approval before approving, rejecting, or closing                                                                                                0.61s  
  ✓ it requires manual confirmation for duplicate affiliate accounts and handles reject, block, and unblock                                                                                              0.72s  
  ✓ it enforces read-only access for staf_jaga and blocks unauthorized roles across verification resources                                                                                               0.51s  

   PASS  Tests\Feature\Auth\AuthenticationTest
  ✓ login screen can be rendered                                                                                                                                                                         5.45s  
  ✓ users can authenticate using the login screen                                                                                                                                                        0.14s  
  ✓ users can not authenticate with invalid password                                                                                                                                                     0.32s  
  ✓ users with two factor enabled are redirected to two factor challenge                                                                                                                                 0.11s  
  ✓ users can logout                                                                                                                                                                                     0.11s  

   PASS  Tests\Feature\Auth\EmailVerificationTest
  ✓ email verification screen can be rendered                                                                                                                                                            0.49s  
  ✓ unverified users are redirected to the email verification prompt                                                                                                                                     0.14s  
  ✓ email can be verified                                                                                                                                                                                0.17s  
  ✓ email is not verified with invalid hash                                                                                                                                                              0.12s  
  ✓ already verified user visiting verification link is redirected without firing event again                                                                                                            0.12s  

   PASS  Tests\Feature\Auth\PasswordConfirmationTest
  ✓ confirm password screen can be rendered                                                                                                                                                              1.53s  

   PASS  Tests\Feature\Auth\PasswordResetTest
  ✓ reset password link screen can be rendered                                                                                                                                                           0.71s  
  ✓ reset password link can be requested                                                                                                                                                                 0.36s  
  ✓ reset password screen can be rendered                                                                                                                                                                0.91s  
  ✓ password can be reset with valid token                                                                                                                                                               0.34s  

   PASS  Tests\Feature\Auth\RegistrationTest
  ✓ registration screen can be rendered                                                                                                                                                                  0.72s  
  ✓ new users can register                                                                                                                                                                               2.31s  

   PASS  Tests\Feature\Auth\TwoFactorChallengeTest
  ✓ two factor challenge redirects to login when not authenticated                                                                                                                                       0.18s  
  ✓ two factor challenge can be rendered                                                                                                                                                                 0.13s  

   PASS  Tests\Feature\BookingPageTest
  ✓ it saves guest choices to booking draft session and restores them on revisit                                                                                                                         4.11s  
  ✓ it preserves booking draft and redirects back to booking page after Fortify email login                                                                                                              0.14s  
  ✓ it allows authenticated user to book a regular package via Livewire and clears draft                                                                                                                 0.26s  
  ✓ it allows authenticated user to book a private package with server-computed distance fee                                                                                                             0.36s  
  ✓ it shows temporary hold warning when account is blocked or reaches open invoice limit                                                                                                                0.19s  

   PASS  Tests\Feature\BookingServiceTest
  ✓ it creates a regular booking atomically, ignores tampered prices, increments seat, creates weekly sessions, and normalizes phone_wa                                                                  0.18s  
  ✓ it rejects regular booking when class capacity is full                                                                                                                                               0.15s  
  ✓ it calculates private booking distance from selected mentor coordinates and falls back to central branch                                                                                             0.15s  
  ✓ it blocks booking for blocked accounts and when open invoice limit is reached                                                                                                                        0.14s  
  ✓ it validates affiliate codes and rejects self-referrals or unapproved codes                                                                                                                          0.12s  
  ✓ it rejects invalid Indonesian WhatsApp numbers                                                                                                                                                       0.11s  
  ✓ it enforces InvoicePolicy and OrderPolicy private address visibility rules                                                                                                                           0.14s  
  ✓ it rejects private booking when student location exceeds mentor service radius                                                                                                                       0.12s  
  ✓ it matches approved affiliate codes case-insensitively with surrounding whitespace                                                                                                                   0.14s  
  ✓ it enforces StudentReportPolicy create rules for approved mentors and owner                                                                                                                          0.12s  

   PASS  Tests\Feature\DashboardTest
  ✓ guests are redirected to the login page                                                                                                                                                              0.11s  
  ✓ authenticated users can visit the dashboard                                                                                                                                                          0.11s  

   PASS  Tests\Feature\ExampleTest
  ✓ returns a successful response                                                                                                                                                                        4.81s  

   PASS  Tests\Feature\ExpireInvoicesCommandTest
  ✓ it expires overdue pending invoices, releases seats, cancels sessions, increments unpaid_fail_count, and skips paused waiting_verification invoices                                                  0.16s  

   PASS  Tests\Feature\FinancePayoutTest
  ✓ it redirects /afiliator portal appropriately for guests and authenticated users                                                                                                                      0.12s  
  ✓ it enforces role-based access for finance payout resources in Filament                                                                                                                               0.53s  
  ✓ it handles affiliate commission eligible, pay, cancel, and blocks invalid transitions via Filament and service                                                                                       0.55s  
  ✓ it creates mentor payouts with validation, handles hold/release/pay workflow, and secures private proof                                                                                              0.75s  

   PASS  Tests\Feature\GoogleAuthTest
  ✓ it redirects back to login with error when Google OAuth credentials are not configured                                                                                                               0.16s  
  ✓ it redirects to Google OAuth provider when configured                                                                                                                                                0.16s  
  ✓ it creates a new siswa user, links social_accounts, preserves booking draft, and redirects to intended booking route                                                                                 0.13s  
  ✓ it links Google account to existing user by email and blocks login for blocked users                                                                                                                 0.13s  
  ✓ it handles invalid OAuth state gracefully without returning 500                                                                                                                                      0.17s  
  ✓ it rejects unverified Google email for a new user                                                                                                                                                    0.12s  
  ✓ it rejects linking an unverified Google email to an existing user                                                                                                                                    0.12s  
  ✓ it rejects Google login and linking for an existing user with two-factor authentication enabled                                                                                                      0.12s  
  ✓ it rejects Google login for an already-linked account with two-factor authentication enabled                                                                                                         0.12s  

   PASS  Tests\Feature\InvoiceNotificationIntegrationTest
  ✓ it sends invoice_created_email after booking commit with invoice variables and skips when template is inactive                                                                                       0.17s  
  ✓ it keeps committed booking intact and logs warning when email delivery throws                                                                                                                        0.13s  
  ✓ it sends invoice_paid_email once on settlement and skips duplicate or paid-after-expiry calls                                                                                                        0.17s  
  ✓ it sends invoice_expired_email only for expired pending invoices and skips paused waiting_verification invoices                                                                                      0.17s  
  ✓ it shows status-aware WhatsApp invoice action and branchClass title on admin ViewOrder page                                                                                                          0.21s  

   PASS  Tests\Feature\LaunchChecklistPageTest
  ✓ it allows only pemilik to access the launch checklist page                                                                                                                                           0.33s  
  ✓ it flags missing launch requirements and hides secret values from rendered output                                                                                                                    0.17s  
  ✓ it marks system ready when required items pass while warning on zero defaults and log mailer                                                                                                         0.15s  
  ✓ it rejects invalid numeric and json values in required settings                                                                                                                                      0.11s  

   PASS  Tests\Feature\ManualTransferNotificationTest
  ✓ it sends manual_proof_underpaid_email after commit with proof amounts, note, and shifted WIB deadline                                                                                                1.76s  
  ✓ it sends manual_proof_rejected_email and skips sending when payment validation fails                                                                                                                 0.54s  
  ✓ it keeps committed rejection and logs warning when email sending throws                                                                                                                              0.39s  
  ✓ it shows status-aware WhatsApp buttons on ViewManualTransferProof without misleading fallback                                                                                                        0.44s  
  ✓ it tracks manual proof notification templates in launch readiness report                                                                                                                             0.14s  
  ✓ it queues invoice_paid_email only after approve succeeds and skips when payment does not match                                                                                                       0.55s  

   PASS  Tests\Feature\ManualTransferTest
  ✓ it stores manual transfer proof on local private disk, pauses deadline, and enforces proof access authorization                                                                                      0.31s  
  ✓ it handles approve action cleanly and activates order                                                                                                                                                0.44s  
  ✓ it handles underpaid -> remaining manual upload -> approved flow and keeps deadline shifted forward                                                                                                  0.67s  
  ✓ it handles reject proof action and restores invoice deadline                                                                                                                                         0.48s  
  ✓ it rejects approve, underpaid, and reject actions when payment does not match invoice                                                                                                                0.65s  

   PASS  Tests\Feature\MentorPortalTest
  ✓ it redirects guests to login, limits mentor work routes to mentors, and keeps mentor application open for web users                                                                                  6.82s  
  ✓ it handles mentor profile submission, private document storage, duplicate prevention, and reapply after rejection                                                                                    0.40s  
  ✓ it limits each approved mentor to one independent branch and validates regular class proposals                                                                                                       0.59s  
  ✓ it enforces paid-only private address visibility and runs full session execution with GPS radius and duration flagging                                                                               0.62s  
  ✓ it requires private no-show proof photo when student is absent and restricts photo access                                                                                                            0.32s  
  ✓ it issues QR reports only for assigned paid orders and displays mentor payouts accurately                                                                                                            0.32s  

   PASS  Tests\Feature\NotificationTemplateAndConfigTest
  ✓ it uses Asia/Jakarta as default application timezone                                                                                                                                                 0.14s  
  ✓ it renders active notification templates with single and double brace placeholders                                                                                                                   0.13s  
  ✓ it builds normalized WhatsApp URLs only for valid Indonesian numbers and active whatsapp templates                                                                                                   0.11s  
  ✓ it sends plain-text template emails via Mailable and guards invalid recipients or wrong channels                                                                                                     0.12s  
  ✓ it renders app header layout without starter kit links and respects user roles                                                                                                                       6.68s  
  ✓ it implements ShouldQueue on TemplateNotificationMail and stores a database queue job                                                                                                                0.16s  

   PASS  Tests\Feature\NotificationTemplateSeederTest
  ✓ it seeds all 10 active notification templates idempotently and passes launch readiness checks                                                                                                        0.14s  
  ✓ it preserves existing customized templates when re-run                                                                                                                                               0.12s  

   PASS  Tests\Feature\PaymentShowTest
  ✓ it authorizes invoice view strictly for owner, redirects guests, and denies other students                                                                                                           0.16s  

   PASS  Tests\Feature\PublicSiteTest
  ✓ it renders home page with active packages, published CMS items, and active announcements only                                                                                                        0.17s  
  ✓ it filters blog index by category and protects unpublished or future blog posts with 404                                                                                                             1.41s  
  ✓ it displays only approved branches and approved classes with accurate seat counts                                                                                                                    0.70s  
  ✓ it renders FAQ and static pages while blocking unpublished pages and sanitizing HTML                                                                                                                 0.64s  

   PASS  Tests\Feature\ReportQrTest
  ✓ it generates a secure token, verification url, and valid svg qr code                                                                                                                                 0.19s  
  ✓ it shows public report verification without leaking private contact or address data                                                                                                                  0.14s  
  ✓ it returns 404 for unknown report verification tokens                                                                                                                                                0.11s  
  ✓ it authorizes qr svg downloads strictly for paid owners and assigned mentors                                                                                                                         0.20s  
  ✓ it blocks student from downloading report qr before invoice is paid                                                                                                                                  0.13s  

   FAIL  Tests\Feature\RoleDashboardAndNavigationTest
  ✓ it redirects guests away from dashboard to login                                                                                                                                                     0.14s  
  ✓ it routes students strictly to student area and blocks Filament admin panel                                                                                                                          0.85s  
  ✓ it routes mentors to mentor portal and blocks Filament admin panel                                                                                                                                   0.24s  
  ⨯ it routes affiliate-only users to affiliate portal and blocks Filament admin panel                                                                                                                   1.17s  
  ✓ it keeps admin roles strictly inside Filament and shows blocked notice cleanly                                                                                                                       3.79s  
  ✓ it renders dynamic page titles on blog and static pages without leaking to subsequent requests                                                                                                       0.20s  

   PASS  Tests\Feature\Settings\ProfileUpdateTest
  ✓ profile page is displayed                                                                                                                                                                            1.20s  
  ✓ profile information can be updated                                                                                                                                                                   0.17s  
  ✓ email is stored in lowercase so the user can still log in                                                                                                                                            0.15s  
  ✓ email must be unique regardless of case                                                                                                                                                              0.16s  
  ✓ email verification status is unchanged when email address is unchanged                                                                                                                               0.20s  
  ✓ user can delete their account                                                                                                                                                                        0.13s  
  ✓ correct password must be provided to delete account                                                                                                                                                  0.14s  

   PASS  Tests\Feature\Settings\SecurityTest
  ✓ security settings page can be rendered                                                                                                                                                               2.87s  
  ✓ security settings page requires password confirmation when enabled                                                                                                                                   0.15s  
  ✓ security settings page renders without two factor when feature is disabled                                                                                                                           0.15s  
  ✓ two factor authentication disabled when confirmation abandoned between requests                                                                                                                      0.16s  
  ✓ two factor setup does not reveal the secret when already enabled                                                                                                                                     0.12s  
  ✓ recovery codes are only loaded when requested                                                                                                                                                        0.45s  
  ✓ password can be updated                                                                                                                                                                              0.20s  
  ✓ correct password must be provided to update password                                                                                                                                                 0.17s  

   PASS  Tests\Feature\StudentDashboardTest
  ✓ it redirects guests away from all student dashboard routes with ('student.dashboard')                                                                                                                0.13s  
  ✓ it redirects guests away from all student dashboard routes with ('student.sessions')                                                                                                                 0.15s  
  ✓ it redirects guests away from all student dashboard routes with ('student.tracking')                                                                                                                 0.11s  
  ✓ it redirects guests away from all student dashboard routes with ('student.invoices')                                                                                                                 0.11s  
  ✓ it redirects guests away from all student dashboard routes with ('student.materials')                                                                                                                0.13s  
  ✓ it redirects guests away from all student dashboard routes with ('student.complaints')                                                                                                               0.12s  
  ✓ it redirects guests away from all student dashboard routes with ('student.affiliate')                                                                                                                0.13s  
  ✓ it renders student dashboard summary for locked and unlocked payment states                                                                                                                          0.18s  
  ✓ it lists only the authenticated student invoices including paused status                                                                                                                             0.56s  
  ✓ it keeps materials and reports locked before payment and unlocks matching content after payment                                                                                                      0.82s  
  ✓ it shows empty state when no paid private session is departing and renders latest tracking coordinates when active                                                                                   0.67s  
  ✓ it prefills affiliate code on booking page from ref query parameter                                                                                                                                  0.16s  

   PASS  Tests\Feature\StudentOperationsTest
  ✓ it reschedules a paid active session and resets mentor response to pending                                                                                                                           0.17s  
  ✓ it rejects rescheduling for unpaid orders, past dates, completed sessions, and other students                                                                                                        0.17s  
  ✓ it cancels a session without internal refund and validates reason and ownership                                                                                                                      0.12s  
  ✓ it creates a mentor change complaint and validates complaint ownership and session match                                                                                                             0.12s  
  ✓ it handles affiliate application, duplicate bank account flagging, and rejected resubmission cleanly                                                                                                 0.12s  
  ✓ it supports session rescheduling, complaint submission, and affiliate ui through livewire pages                                                                                                      2.21s  

   PASS  Tests\Feature\XenditPaymentTest
  ✓ it creates a Xendit invoice via Http::fake with Basic Auth and reuses pending invoice                                                                                                                0.23s  
  ✓ it processes Xendit webhook without CSRF token, rejects bad callback token, and settles idempotently with affiliate commission                                                                       0.13s  
  ✓ it does not reactivate an expired invoice when a late Xendit PAID webhook arrives                                                                                                                    0.12s  
  ✓ it ignores Xendit webhook when the matched payment method is not Xendit                                                                                                                              0.12s  
  ✓ it does not settle an invoice when Xendit PAID webhook omits payment amount                                                                                                                          0.14s  
  ✓ it does not settle an invoice when Xendit SETTLED webhook reports an underpaid amount                                                                                                                0.12s  
  ────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────  
   FAILED  Tests\Feature\RoleDashboardAndNavigationTest > it routes affiliate-only users to affiliate portal and blocks Filament admin panel                                                                    
  Expected: <!DOCTYPE html>\n
<html lang="id">\n
    <head>\n
        <meta charset="utf-8" />\n
<meta name="viewport" content="width=device-width, initial-scale=1.0" />\n
\n
<title>Program Afiliator - Aqila Persada</title>\n
\n
<link rel="icon" href="/favicon.ico?v=2" sizes="any">\n
<link rel="icon" href="/favicon.png?v=2" type="image/png" sizes="64x64">\n
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">\n
\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/plus-jakarta-sans-400-normal-Dhut76fR.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/plus-jakarta-sans-500-normal-Bf-nb4oT.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/plus-jakarta-sans-600-normal-DLTa1BUW.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/plus-jakarta-sans-700-normal-CfpNZvy6.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/plus-jakarta-sans-800-normal-CusIZhrK.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/bricolage-grotesque-500-normal-DEDBoLFO.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/bricolage-grotesque-600-normal-nxTgbNFE.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/bricolage-grotesque-700-normal-gtcctNPv.woff2" type="font/woff2" crossorigin="anonymous" />\n
<link rel="preload" as="font" href="http://localhost:8000/build/assets/bricolage-grotesque-800-normal-J50vIsBe.woff2" type="font/woff2" crossorigin="anonymous" />\n
<style>\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 400;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-400-normal-Dhut76fR.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 400;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-400-normal-BDKaGhyp.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 500;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-500-normal-Bf-nb4oT.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 500;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-500-normal-DYtqi0QS.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 600;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-600-normal-DLTa1BUW.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 600;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-600-normal-BR_Ojra4.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 700;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-700-normal-CfpNZvy6.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 700;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-700-normal-DqEcQeE5.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 800;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-800-normal-CusIZhrK.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Plus Jakarta Sans";\n
  font-style: normal;\n
  font-weight: 800;\n
  font-display: swap;\n
  src: url("/build/assets/plus-jakarta-sans-800-normal-BRNHt2w0.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 500;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-500-normal-DEDBoLFO.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 500;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-500-normal-CV-uA8Lw.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 600;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-600-normal-nxTgbNFE.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 600;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-600-normal-Bw0J83-2.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 700;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-700-normal-gtcctNPv.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 700;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-700-normal-DvJDmrLu.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 800;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-800-normal-J50vIsBe.woff2") format("woff2");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
@font-face {\n
  font-family: "Bricolage Grotesque";\n
  font-style: normal;\n
  font-weight: 800;\n
  font-display: swap;\n
  src: url("/build/assets/bricolage-grotesque-800-normal-Br4b-5gk.woff") format("woff");\n
  unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;\n
}\n
\n
:root {\n
  --font-plus-jakarta-sans: "Plus Jakarta Sans";\n
  --font-bricolage-grotesque: "Bricolage Grotesque";\n
}\n
\n
.font-plus-jakarta-sans {\n
  font-family: var(--font-plus-jakarta-sans);\n
}\n
\n
.font-bricolage-grotesque {\n
  font-family: var(--font-bricolage-grotesque);\n
}\n
</style>\n
<link rel="preload" as="style" href="http://localhost:8000/build/assets/app-CJs1ewwU.css" /><link rel="modulepreload" as="script" href="http://localhost:8000/build/assets/app-BsR5J71q.js" /><link rel="stylesheet" href="http://localhost:8000/build/assets/app-CJs1ewwU.css" data-navigate-track="reload" /><script type="module" src="http://localhost:8000/build/assets/app-BsR5J71q.js" data-navigate-track="reload"></script><script>\n
    document.documentElement.classList.remove('dark');\n
    try {\n
        window.localStorage.removeItem('flux.appearance');\n
        window.localStorage.removeItem('aqila.appearance.initialized');\n
    } catch {}\n
</script>    <!-- Livewire Styles --><style >[wire\:loading][wire\:loading], [wire\:loading\.delay][wire\:loading\.delay], [wire\:loading\.list-item][wire\:loading\.list-item], [wire\:loading\.inline-block][wire\:loading\.inline-block], [wire\:loading\.inline][wire\:loading\.inline], [wire\:loading\.block][wire\:loading\.block], [wire\:loading\.flex][wire\:loading\.flex], [wire\:loading\.table][wire\:loading\.table], [wire\:loading\.grid][wire\:loading\.grid], [wire\:loading\.inline-flex][wire\:loading\.inline-flex] {display: none;}[wire\:loading\.delay\.none][wire\:loading\.delay\.none], [wire\:loading\.delay\.shortest][wire\:loading\.delay\.shortest], [wire\:loading\.delay\.shorter][wire\:loading\.delay\.shorter], [wire\:loading\.delay\.short][wire\:loading\.delay\.short], [wire\:loading\.delay\.default][wire\:loading\.delay\.default], [wire\:loading\.delay\.long][wire\:loading\.delay\.long], [wire\:loading\.delay\.longer][wire\:loading\.delay\.longer], [wire\:loading\.delay\.longest][wire\:loading\.delay\.longest] {display: none;}[wire\:offline][wire\:offline] {display: none;}[wire\:dirty]:not(textarea):not(input):not(select) {display: none;}:root {--livewire-progress-bar-color: #2299dd;}[x-cloak="x-cloak"],[x-cloak=""] {display: none !important;}[wire\:cloak="wire:cloak"],[wire\:cloak=""] {display: none !important;}dialog#livewire-error::backdrop {background-color: rgba(0, 0, 0, .6);}</style>\n
</head>\n
    <body class="aqila-public flex min-h-screen flex-col bg-lavender-gray font-sans text-ink-slate antialiased selection:bg-soft-lavender selection:text-deep-violet">\n
                <div class="border-b border-white/10 bg-deep-violet text-xs text-white sm:text-sm">\n
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2 sm:px-6 lg:px-8">\n
                <div class="aqila-marquee min-w-0 flex-1 overflow-hidden">\n
                                            <div class="aqila-marquee-group" >\n
                                                            <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap">\n
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide bg-light-mint text-ink-slate">\n
                                        <span class="size-1.5 rounded-full bg-persada-green"></span>\n
                                        Bimbel Aqila Persada\n
                                    </span>\n
                                    <span class="font-medium text-white/95">Kelas Reguler di Cabang Resmi &amp; Privat ke Rumah</span>\n
                                </span>\n
                                                    </div>\n
                                            <div class="aqila-marquee-group"  aria-hidden="true" >\n
                                                            <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap">\n
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide bg-light-mint text-ink-slate">\n
                                        <span class="size-1.5 rounded-full bg-persada-green"></span>\n
                                        Bimbel Aqila Persada\n
                                    </span>\n
                                    <span class="font-medium text-white/95">Kelas Reguler di Cabang Resmi &amp; Privat ke Rumah</span>\n
                                </span>\n
                                                    </div>\n
                                    </div>\n
            </div>\n
        </div>\n
\n
        <header\n
            x-data="{ scrolled: false, mobileMenuOpen: false, openMenu: null }"\n
            x-init="scrolled = window.scrollY > 40"\n
            @scroll.window.passive="scrolled = window.scrollY > 40"\n
            @keydown.escape.window="openMenu = null; mobileMenuOpen = false"\n
            x-on:livewire:navigated.window="scrolled = window.scrollY > 40; openMenu = null; mobileMenuOpen = false"\n
            class="sticky top-0 z-50 w-full transition-all duration-300"\n
            :class="scrolled ? 'px-3 pt-2 sm:px-6' : ''"\n
        >\n
            <div\n
                class="transition-all duration-300"\n
                :class="scrolled\n
                    ? 'mx-auto max-w-7xl rounded-2xl border border-white/20 bg-deep-violet/95 shadow-lg shadow-deep-violet/20 backdrop-blur-lg md:rounded-full'\n
                    : 'w-full border-b border-white/15 bg-deep-violet/90 backdrop-blur-lg'"\n
            >\n
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">\n
                    <a href="http://localhost:8000" class="flex shrink-0 items-center gap-2.5 text-white" wire:navigate>\n
                        <span class="flex size-9 shrink-0 items-center justify-center">\n
                            <img\n
    src="http://localhost:8000/images/logo-aqila-white.png"\n
    alt="Aqila Persada"\n
    decoding="async"\n
    class="object-contain size-full scale-[1.1] object-contain"\n
/>                        </span>\n
                        <span class="leading-tight">\n
                            <span class="block text-sm font-extrabold tracking-tight sm:text-base">Aqila Persada</span>\n
                            <span class="hidden text-[11px] font-medium text-white/75 sm:block">Terarah &middot; Terlatih &middot; Terukur</span>\n
                        </span>\n
                    </a>\n
\n
                                        <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">\n
                        <a\n
                            href="http://localhost:8000/cabang"\n
                                                        class="rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 text-white/90 hover:bg-white/10 hover:text-white"\n
                            wire:navigate\n
                        >\n
                            Cabang\n
                        </a>\n
\n
                        <div class="relative" @click.outside="if (openMenu === 'info') openMenu = null">\n
                            <button\n
                                type="button"\n
                                @click="openMenu = openMenu === 'info' ? null : 'info'"\n
                                :aria-expanded="(openMenu === 'info').toString()"\n
                                aria-haspopup="menu"\n
                                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium transition duration-200 text-white/90 hover:bg-white/10 hover:text-white"\n
                            >\n
                                Informasi\n
                                <svg\n
                                    class="size-4 transition-transform duration-200"\n
                                    :class="openMenu === 'info' ? 'rotate-180' : ''"\n
                                    viewBox="0 0 20 20"\n
                                    fill="currentColor"\n
                                    aria-hidden="true"\n
                                >\n
                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />\n
                                </svg>\n
                            </button>\n
\n
                            <div\n
                                x-show="openMenu === 'info'"\n
                                x-cloak\n
                                x-transition:enter="transition ease-out duration-150"\n
                                x-transition:enter-start="opacity-0 translate-y-1 scale-95"\n
                                x-transition:enter-end="opacity-100 translate-y-0 scale-100"\n
                                x-transition:leave="transition ease-in duration-100"\n
                                x-transition:leave-start="opacity-100 translate-y-0 scale-100"\n
                                x-transition:leave-end="opacity-0 translate-y-1 scale-95"\n
                                role="menu"\n
                                class="absolute left-0 top-full z-50 mt-2.5 w-56 origin-top-left rounded-2xl border border-muted-border bg-white p-1.5 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"\n
                            >\n
                                <a\n
                                    href="http://localhost:8000#program"\n
                                    role="menuitem"\n
                                    @click="openMenu = null"\n
                                     wire:navigate                                     class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"\n
                                >\n
                                    Program &amp; Paket\n
                                </a>\n
                                <a\n
                                    href="http://localhost:8000#formula-3t"\n
                                    role="menuitem"\n
                                    @click="openMenu = null"\n
                                     wire:navigate                                     class="flex items-center rounded-xl px-3 py-2 text-sm font-medium text-ink-slate transition duration-150 hover:bg-soft-lavender hover:text-deep-violet"\n
                                >\n
                                    Formula 3T\n
                                </a>\n
                                <div class="my-1 border-t border-muted-border/70"></div>\n
                                <a\n
                                    href="http://localhost:8000/blog"\n
                                    role="menuitem"\n
                                    @click="openMenu = null"\n
                                                                        class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet"\n
                                    wire:navigate\n
                                >\n
                                    Blog &amp; Artikel\n
                                </a>\n
                                <a\n
                                    href="http://localhost:8000/faq"\n
                                    role="menuitem"\n
                                    @click="openMenu = null"\n
                                                                        class="flex items-center rounded-xl px-3 py-2 text-sm transition duration-150 font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet"\n
                                    wire:navigate\n
                                >\n
                                    FAQ &amp; Testimoni\n
                                </a>\n
                                                            </div>\n
                        </div>\n
\n
                                                    <div class="relative ml-1" @click.outside="if (openMenu === 'profile') openMenu = null">\n
                                <button\n
                                    type="button"\n
                                    @click="openMenu = openMenu === 'profile' ? null : 'profile'"\n
                                    :aria-expanded="(openMenu === 'profile').toString()"\n
                                    aria-haspopup="menu"\n
                                    aria-label="Menu profil akun"\n
                                    title="Budi Afiliator"\n
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border p-0.5 pr-2 transition duration-200 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-light-mint border-light-mint/70 bg-white/20 text-white"\n
                                >\n
                                    <span class="flex size-8 items-center justify-center rounded-full bg-white text-xs font-extrabold text-deep-violet shadow-xs">\n
                                        BA\n
                                    </span>\n
                                    <svg\n
                                        class="size-3.5 transition-transform duration-200"\n
                                        :class="openMenu === 'profile' ? 'rotate-180' : ''"\n
                                        viewBox="0 0 20 20"\n
                                        fill="currentColor"\n
                                        aria-hidden="true"\n
                                    >\n
                                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />\n
                                    </svg>\n
                                </button>\n
\n
                                <div\n
                                    x-show="openMenu === 'profile'"\n
                                    x-cloak\n
                                    x-transition:enter="transition ease-out duration-150"\n
                                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"\n
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"\n
                                    x-transition:leave="transition ease-in duration-100"\n
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"\n
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"\n
                                    role="menu"\n
                                    class="absolute right-0 top-full z-50 mt-2.5 w-64 origin-top-right rounded-2xl border border-muted-border bg-white p-2 shadow-xl shadow-deep-violet/15 dark:shadow-black/40"\n
                                >\n
                                    <div class="mb-1.5 flex items-center gap-3 rounded-xl bg-soft-lavender/65 p-3">\n
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-deep-violet text-sm font-extrabold text-white shadow-xs">\n
                                            BA\n
                                        </span>\n
                                        <div class="min-w-0 flex-1">\n
                                            <p class="truncate text-sm font-bold text-ink-slate">Budi Afiliator</p>\n
                                            <p class="truncate text-xs text-ink-slate/65">yuliarti.jaiman@example.net</p>\n
                                            <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800">\n
                                                Afiliator\n
                                            </span>\n
                                        </div>\n
                                    </div>\n
\n
                                                                            <a\n
                                            href="http://localhost:8000/siswa/afiliator"\n
                                            role="menuitem"\n
                                            @click="openMenu = null"\n
                                             aria-current="page"                                             class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 bg-soft-lavender font-semibold text-deep-violet"\n
                                            wire:navigate\n
                                        >\n
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">\n
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />\n
                                            </svg>\n
                                            Portal Afiliator\n
                                        </a>\n
                                    \n
                                                                            <div class="my-1.5 border-t border-muted-border/70"></div>\n
                                        <a\n
                                            href="http://localhost:8000/settings/profile"\n
                                            role="menuitem"\n
                                            @click="openMenu = null"\n
                                                                                        class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet"\n
                                            wire:navigate\n
                                        >\n
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">\n
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />\n
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />\n
                                            </svg>\n
                                            Pengaturan Akun\n
                                        </a>\n
                                        <a\n
                                            href="http://localhost:8000/settings/security"\n
                                            role="menuitem"\n
                                            @click="openMenu = null"\n
                                                                                        class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition duration-150 font-medium text-ink-slate hover:bg-soft-lavender hover:text-deep-violet"\n
                                            wire:navigate\n
                                        >\n
                                            <svg class="size-4 shrink-0 opacity-75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">\n
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />\n
                                            </svg>\n
                                            Keamanan Akun\n
                                        </a>\n
                                    \n
                                    <div class="my-1.5 border-t border-muted-border/70"></div>\n
                                    <form method="POST" action="http://localhost:8000/logout" class="w-full">\n
                                        <input type="hidden" name="_token" value="NDv4NNIW0jxCVWQ8yfYC7tnxtQB7VrNUiM4Q8Rt3" autocomplete="off">                                        <button\n
                                            type="submit"\n
                                            role="menuitem"\n
                                            class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-600 transition duration-150 hover:bg-rose-50 hover:text-rose-700"\n
                                        >\n
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">\n
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />\n
                                            </svg>\n
                                            Keluar\n
                                        </button>\n
                                    </form>\n
                                </div>\n
                            </div>\n
                        \n
\n
                        <a href="http://localhost:8000/pesan" class="group ml-2 inline-flex items-center gap-1.5 rounded-full bg-persada-green px-4 py-2 text-sm font-bold text-ink-slate shadow-sm transition duration-200 hover:bg-light-mint active:scale-[0.98]" wire:navigate>\n
                            Pesan Kelas\n
                            <svg class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">\n
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />\n
                            </svg>\n
                        </a>\n
                    </nav>\n
\n
                    <div class="flex items-center gap-2 lg:hidden">\n
                        <a href="http://localhost:8000/pesan" class="inline-flex items-center rounded-full bg-persada-green px-3.5 py-1.5 text-xs font-bold text-ink-slate transition duration-200 hover:bg-light-mint active:scale-[0.98] sm:text-sm" wire:navigate>\n
                            Pesan Kelas\n
                        </a>\n
                        <button\n
                            type="button"\n
                            @click="mobileMenuOpen = !mobileMenuOpen"\n
                            :aria-expanded="mobileMenuOpen.toString()"\n
                            aria-label="Buka menu navigasi"\n
                            class="inline-flex size-9 items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"\n
                        >\n
                            <svg x-show="!mobileMenuOpen" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">\n
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />\n
                            </svg>\n
                            <svg x-show="mobileMenuOpen" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">\n
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />\n
                            </svg>\n
                        </button>\n
                    </div>\n
                </div>\n
\n
                <div\n
                    x-show="mobileMenuOpen"\n
                    x-cloak\n
                    x-transition:enter="transition ease-out duration-200"\n
                    x-transition:enter-start="opacity-0 -translate-y-1"\n
                    x-transition:enter-end="opacity-100 translate-y-0"\n
                    x-transition:leave="transition ease-in duration-150"\n
                    x-transition:leave-start="opacity-100 translate-y-0"\n
                    x-transition:leave-end="opacity-0 -translate-y-1"\n
                    class="border-t border-white/15 px-4 py-3 lg:hidden"\n
                >\n
                    <nav class="flex flex-col gap-1" aria-label="Navigasi seluler">\n
                        <a href="http://localhost:8000/cabang" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>\n
                            Cabang\n
                        </a>\n
                        <a href="http://localhost:8000/blog" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>\n
                            Blog\n
                        </a>\n
                        <a href="http://localhost:8000/faq" @click="mobileMenuOpen = false" class="rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>\n
                            FAQ\n
                        </a>\n
                                                                            <div class="mt-2 border-t border-white/15 pt-3">\n
                                <div class="mb-2 flex items-center gap-3 rounded-xl bg-white/10 p-3">\n
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-deep-violet">\n
                                        BA\n
                                    </span>\n
                                    <div class="min-w-0 flex-1">\n
                                        <p class="truncate text-sm font-bold text-white">Budi Afiliator</p>\n
                                        <p class="truncate text-xs text-white/75">yuliarti.jaiman@example.net</p>\n
                                        <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide bg-amber-300 text-ink-slate">\n
                                            Afiliator\n
                                        </span>\n
                                    </div>\n
                                </div>\n
\n
                                                                    <a href="http://localhost:8000/siswa/afiliator" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>\n
                                        Portal Afiliator\n
                                    </a>\n
                                \n
                                                                    <div class="my-1.5 border-t border-white/15"></div>\n
                                    <a href="http://localhost:8000/settings/profile" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>\n
                                        Pengaturan Akun\n
                                    </a>\n
                                    <a href="http://localhost:8000/settings/security" @click="mobileMenuOpen = false" class="block rounded-xl px-3 py-2 text-sm font-medium text-white/95 transition hover:bg-white/10" wire:navigate>\n
                                        Keamanan Akun\n
                                    </a>\n
                                \n
                                <div class="my-1.5 border-t border-white/15"></div>\n
                                <form method="POST" action="http://localhost:8000/logout" class="w-full">\n
                                    <input type="hidden" name="_token" value="NDv4NNIW0jxCVWQ8yfYC7tnxtQB7VrNUiM4Q8Rt3" autocomplete="off">                                    <button type="submit" class="w-full cursor-pointer rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-200 transition hover:bg-rose-500/20 hover:text-white">\n
                                        Keluar\n
                                    </button>\n
                                </form>\n
                            </div>\n
                                            </nav>\n
                </div>\n
            </div>\n
        </header>\n
\n
        <main wire:transition.navigate class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-10 lg:px-8">\n
            <div wire:snapshot="{&quot;data&quot;:{&quot;phoneWa&quot;:&quot;&quot;,&quot;bankName&quot;:&quot;&quot;,&quot;bankAccountNumber&quot;:&quot;&quot;,&quot;bankAccountName&quot;:&quot;&quot;,&quot;successMessage&quot;:null},&quot;memo&quot;:{&quot;id&quot;:&quot;qW6iVeSr7VlrC3jnXiwM&quot;,&quot;name&quot;:&quot;pages::student.affiliate&quot;,&quot;filamentPanel&quot;:false,&quot;filamentTenant&quot;:false,&quot;filamentConfiguration&quot;:false,&quot;path&quot;:&quot;siswa\/afiliator&quot;,&quot;method&quot;:&quot;GET&quot;,&quot;origin&quot;:&quot;http:\/\/localhost:8000&quot;,&quot;route&quot;:{&quot;uri&quot;:&quot;siswa\/afiliator&quot;,&quot;domain&quot;:null},&quot;release&quot;:&quot;a-a-a&quot;,&quot;children&quot;:[],&quot;scripts&quot;:[],&quot;assets&quot;:[],&quot;errors&quot;:[],&quot;locale&quot;:&quot;id&quot;,&quot;islands&quot;:[]},&quot;checksum&quot;:&quot;21cf0a62d13c627cc185003bcd31ab385b83005be889ab97f893e2b61086aac6&quot;}" wire:effects="{&quot;partials&quot;:[]}" wire:id="qW6iVeSr7VlrC3jnXiwM" wire:name="pages::student.affiliate" class="space-y-6">\n
    <section class="hero-showcase-gradient relative overflow-hidden rounded-3xl px-6 py-7 text-white shadow-lg shadow-deep-violet/15 sm:px-8 sm:py-8">\n
        <div class="pointer-events-none absolute -top-20 -right-20 size-56 rounded-full bg-white/10 blur-3xl"></div>\n
        <div class="pointer-events-none absolute -bottom-24 -left-16 size-48 rounded-full bg-light-mint/15 blur-3xl"></div>\n
\n
        <div class="relative max-w-2xl space-y-2">\n
            <span class="inline-flex items-center rounded-full border border-white/25 bg-white/15 px-3 py-1 text-xs font-bold uppercase tracking-wider text-light-mint backdrop-blur-sm">\n
                Portal Siswa\n
            </span>\n
            <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">\n
                Program Afiliator\n
            </h1>\n
            <p class="text-sm leading-relaxed text-white/90">\n
                Bagikan kode referral Anda dan pantau riwayat komisi dari pesanan yang sudah lunas.\n
            </p>\n
        </div>\n
    </section>\n
\n
    <nav aria-label="Menu Dashboard Siswa" class="flex flex-wrap gap-2 rounded-2xl border border-muted-border bg-white p-2 shadow-xs">\n
    <!--[if BLOCK]><![endif]-->                <a\n
            href="http://localhost:8000/siswa"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet"\n
                    >\n
            Ringkasan\n
        </a>\n
                    <a\n
            href="http://localhost:8000/siswa/jadwal"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet"\n
                    >\n
            Jadwal &amp; Sesi\n
        </a>\n
                    <a\n
            href="http://localhost:8000/siswa/lacak"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet"\n
                    >\n
            Lacak Mentor\n
        </a>\n
                    <a\n
            href="http://localhost:8000/siswa/tagihan"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet"\n
                    >\n
            Tagihan\n
        </a>\n
                    <a\n
            href="http://localhost:8000/siswa/materi"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet"\n
                    >\n
            Materi &amp; Rapor\n
        </a>\n
                    <a\n
            href="http://localhost:8000/siswa/keluhan"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition border border-transparent text-ink-slate/80 hover:border-aqila-purple/25 hover:bg-soft-lavender/60 hover:text-deep-violet"\n
                    >\n
            Keluhan\n
        </a>\n
                    <a\n
            href="http://localhost:8000/siswa/afiliator"\n
            wire:navigate\n
            class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-bold transition bg-deep-violet text-white shadow-xs shadow-deep-violet/20"\n
             aria-current="page"         >\n
            Afiliator\n
        </a>\n
    <!--[if ENDBLOCK]><![endif]--></nav>\n
\n
    <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->\n
    \n
    <!--[if BLOCK]><![endif]-->        <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->\n
        <section class="max-w-xl overflow-hidden rounded-2xl border border-muted-border bg-white shadow-xs">\n
            <div class="h-1.5 w-full bg-gradient-to-r from-deep-violet via-aqila-purple to-persada-green"></div>\n
            <div class="space-y-4 p-6">\n
                <h2 class="text-lg font-extrabold tracking-tight text-ink-slate">\n
                    Formulir Pendaftaran Afiliator\n
                </h2>\n
\n
                <form wire:submit="submit" class="space-y-4">\n
                    <div>\n
                        <ui-field class="min-w-0 [&amp;:not(:has([data-flux-field])):has([data-flux-control][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-radio-group][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-checkbox-group][disabled])&gt;[data-flux-label]]:opacity-50 block *:data-flux-label:mb-3 [&amp;&gt;[data-flux-label]:has(+[data-flux-description])]:mb-2 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mt-0 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mb-3 [&amp;&gt;[data-flux-description]:first-child:has(+*)]:mb-3 [&amp;&gt;*:not([data-flux-label])+[data-flux-description]]:mt-3" data-flux-field>\n
    <ui-label class="inline-flex items-center text-sm font-medium  [:where(&amp;)]:text-zinc-800 [:where(&amp;)]:dark:text-white [&amp;:has([data-flux-label-trailing])]:flex" data-flux-label>\n
    Nomor WhatsApp (Opsional)\n
\n
    \n
    \n
    </ui-label>\n
        \n
        \n
        <div class="w-full relative block group/input" data-flux-input>\n
            \n
            <input\n
                type="tel"\n
                \n
                class="w-full border block disabled:shadow-none dark:shadow-none appearance-none text-base sm:text-sm rounded-lg py-2 h-10 leading-[1.375rem] ps-3 pe-3 bg-white dark:bg-white/10 dark:disabled:bg-white/[7%] text-zinc-700 disabled:text-zinc-500 placeholder-zinc-400 disabled:placeholder-zinc-400/70 dark:text-zinc-300 dark:disabled:text-zinc-400 dark:placeholder-zinc-400 dark:disabled:placeholder-zinc-500 shadow-xs border-zinc-200 border-b-zinc-300/80 disabled:border-b-zinc-200 dark:border-white/10 dark:disabled:border-white/5 data-invalid:shadow-none data-invalid:border-red-500 dark:data-invalid:border-red-500 disabled:data-invalid:border-red-500 dark:disabled:data-invalid:border-red-500" wire:model="phoneWa" label="Nomor WhatsApp (Opsional)" placeholder="081234567890"\n
                 name="phone_wa"                                                                                                 data-flux-control\n
                data-flux-group-target\n
                                            >\n
\n
                    </div>\n
\n
        \n
                <div role="alert" aria-live="polite" aria-atomic="true" class="mt-3 text-sm font-medium text-red-500 dark:text-red-400 hidden" data-flux-error>\n
    </div>\n
</ui-field>\n
                        <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->                    </div>\n
\n
                    <div>\n
                        <ui-field class="min-w-0 [&amp;:not(:has([data-flux-field])):has([data-flux-control][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-radio-group][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-checkbox-group][disabled])&gt;[data-flux-label]]:opacity-50 block *:data-flux-label:mb-3 [&amp;&gt;[data-flux-label]:has(+[data-flux-description])]:mb-2 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mt-0 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mb-3 [&amp;&gt;[data-flux-description]:first-child:has(+*)]:mb-3 [&amp;&gt;*:not([data-flux-label])+[data-flux-description]]:mt-3" data-flux-field>\n
    <ui-label class="inline-flex items-center text-sm font-medium  [:where(&amp;)]:text-zinc-800 [:where(&amp;)]:dark:text-white [&amp;:has([data-flux-label-trailing])]:flex" data-flux-label>\n
    Nama Bank\n
\n
    \n
    \n
    </ui-label>\n
        \n
        \n
        <div class="w-full relative block group/input" data-flux-input>\n
            \n
            <input\n
                type="text"\n
                \n
                class="w-full border block disabled:shadow-none dark:shadow-none appearance-none text-base sm:text-sm rounded-lg py-2 h-10 leading-[1.375rem] ps-3 pe-3 bg-white dark:bg-white/10 dark:disabled:bg-white/[7%] text-zinc-700 disabled:text-zinc-500 placeholder-zinc-400 disabled:placeholder-zinc-400/70 dark:text-zinc-300 dark:disabled:text-zinc-400 dark:placeholder-zinc-400 dark:disabled:placeholder-zinc-500 shadow-xs border-zinc-200 border-b-zinc-300/80 disabled:border-b-zinc-200 dark:border-white/10 dark:disabled:border-white/5 data-invalid:shadow-none data-invalid:border-red-500 dark:data-invalid:border-red-500 disabled:data-invalid:border-red-500 dark:disabled:data-invalid:border-red-500" wire:model="bankName" label="Nama Bank" placeholder="Contoh: BCA / Mandiri / BRI"\n
                 name="bank_name"                                                                                                 data-flux-control\n
                data-flux-group-target\n
                                            >\n
\n
                    </div>\n
\n
        \n
                <div role="alert" aria-live="polite" aria-atomic="true" class="mt-3 text-sm font-medium text-red-500 dark:text-red-400 hidden" data-flux-error>\n
    </div>\n
</ui-field>\n
                        <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->                    </div>\n
\n
                    <div>\n
                        <ui-field class="min-w-0 [&amp;:not(:has([data-flux-field])):has([data-flux-control][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-radio-group][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-checkbox-group][disabled])&gt;[data-flux-label]]:opacity-50 block *:data-flux-label:mb-3 [&amp;&gt;[data-flux-label]:has(+[data-flux-description])]:mb-2 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mt-0 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mb-3 [&amp;&gt;[data-flux-description]:first-child:has(+*)]:mb-3 [&amp;&gt;*:not([data-flux-label])+[data-flux-description]]:mt-3" data-flux-field>\n
    <ui-label class="inline-flex items-center text-sm font-medium  [:where(&amp;)]:text-zinc-800 [:where(&amp;)]:dark:text-white [&amp;:has([data-flux-label-trailing])]:flex" data-flux-label>\n
    Nomor Rekening\n
\n
    \n
    \n
    </ui-label>\n
        \n
        \n
        <div class="w-full relative block group/input" data-flux-input>\n
            \n
            <input\n
                type="text"\n
                \n
                class="w-full border block disabled:shadow-none dark:shadow-none appearance-none text-base sm:text-sm rounded-lg py-2 h-10 leading-[1.375rem] ps-3 pe-3 bg-white dark:bg-white/10 dark:disabled:bg-white/[7%] text-zinc-700 disabled:text-zinc-500 placeholder-zinc-400 disabled:placeholder-zinc-400/70 dark:text-zinc-300 dark:disabled:text-zinc-400 dark:placeholder-zinc-400 dark:disabled:placeholder-zinc-500 shadow-xs border-zinc-200 border-b-zinc-300/80 disabled:border-b-zinc-200 dark:border-white/10 dark:disabled:border-white/5 data-invalid:shadow-none data-invalid:border-red-500 dark:data-invalid:border-red-500 disabled:data-invalid:border-red-500 dark:disabled:data-invalid:border-red-500" wire:model="bankAccountNumber" label="Nomor Rekening" placeholder="1234567890"\n
                 name="bank_account_number"                                                                                                 data-flux-control\n
                data-flux-group-target\n
                                            >\n
\n
                    </div>\n
\n
        \n
                <div role="alert" aria-live="polite" aria-atomic="true" class="mt-3 text-sm font-medium text-red-500 dark:text-red-400 hidden" data-flux-error>\n
    </div>\n
</ui-field>\n
                        <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->                    </div>\n
\n
                    <div>\n
                        <ui-field class="min-w-0 [&amp;:not(:has([data-flux-field])):has([data-flux-control][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-radio-group][disabled])&gt;[data-flux-label]]:opacity-50 [&amp;:has(&gt;[data-flux-checkbox-group][disabled])&gt;[data-flux-label]]:opacity-50 block *:data-flux-label:mb-3 [&amp;&gt;[data-flux-label]:has(+[data-flux-description])]:mb-2 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mt-0 [&amp;&gt;[data-flux-label]+[data-flux-description]]:mb-3 [&amp;&gt;[data-flux-description]:first-child:has(+*)]:mb-3 [&amp;&gt;*:not([data-flux-label])+[data-flux-description]]:mt-3" data-flux-field>\n
    <ui-label class="inline-flex items-center text-sm font-medium  [:where(&amp;)]:text-zinc-800 [:where(&amp;)]:dark:text-white [&amp;:has([data-flux-label-trailing])]:flex" data-flux-label>\n
    Nama Pemilik Rekening\n
\n
    \n
    \n
    </ui-label>\n
        \n
        \n
        <div class="w-full relative block group/input" data-flux-input>\n
            \n
            <input\n
                type="text"\n
                \n
                class="w-full border block disabled:shadow-none dark:shadow-none appearance-none text-base sm:text-sm rounded-lg py-2 h-10 leading-[1.375rem] ps-3 pe-3 bg-white dark:bg-white/10 dark:disabled:bg-white/[7%] text-zinc-700 disabled:text-zinc-500 placeholder-zinc-400 disabled:placeholder-zinc-400/70 dark:text-zinc-300 dark:disabled:text-zinc-400 dark:placeholder-zinc-400 dark:disabled:placeholder-zinc-500 shadow-xs border-zinc-200 border-b-zinc-300/80 disabled:border-b-zinc-200 dark:border-white/10 dark:disabled:border-white/5 data-invalid:shadow-none data-invalid:border-red-500 dark:data-invalid:border-red-500 disabled:data-invalid:border-red-500 dark:disabled:data-invalid:border-red-500" wire:model="bankAccountName" label="Nama Pemilik Rekening"\n
                 name="bank_account_name"                                                                                                 data-flux-control\n
                data-flux-group-target\n
                                            >\n
\n
                    </div>\n
\n
        \n
                <div role="alert" aria-live="polite" aria-atomic="true" class="mt-3 text-sm font-medium text-red-500 dark:text-red-400 hidden" data-flux-error>\n
    </div>\n
</ui-field>\n
                        <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->                    </div>\n
\n
                    <!--[if BLOCK]><![endif]--><!--[if ENDBLOCK]><![endif]-->\n
                    <button type="submit" class="relative items-center font-medium justify-center whitespace-nowrap disabled:opacity-50 dark:disabled:opacity-50 disabled:cursor-default disabled:pointer-events-none disabled:shadow-none justify-center h-10 text-sm rounded-lg gap-2 ps-4 pe-4 inline-flex  bg-[var(--color-accent)] hover:bg-[color-mix(in_oklab,_var(--color-accent),_transparent_10%)] text-[var(--color-accent-foreground)] border border-black/10 dark:border-0 shadow-[inset_0px_1px_--theme(--color-white/.2)] [[data-flux-button-group]_&amp;]:border-e-0 [:is([data-flux-button-group]&gt;&amp;:last-child,_[data-flux-button-group]_:last-child&gt;&amp;)]:border-e-[1px] dark:[:is([data-flux-button-group]&gt;&amp;:last-child,_[data-flux-button-group]_:last-child&gt;&amp;)]:border-e-0 [:is([data-flux-button-group]&gt;&amp;:not(:first-child),_[data-flux-button-group]_:not(:first-child)&gt;&amp;)]:border-s-[1px]! [:is([data-flux-button-group]&gt;&amp;:not(:first-child),_[data-flux-button-group]_:not(:first-child)&gt;&amp;)]:border-s-[color-mix(in_srgb,var(--color-accent-foreground),transparent_85%)] *:transition-opacity [&amp;[disabled]&gt;:not([data-flux-loading-indicator])]:opacity-0 [&amp;[disabled]&gt;[data-flux-loading-indicator]]:opacity-100 [&amp;[disabled]]:pointer-events-none   min-h-11 cursor-pointer" data-flux-button="data-flux-button" data-flux-group-target="data-flux-group-target" wire:loading.attr="disabled">\n
        <div class="absolute inset-0 flex items-center justify-center opacity-0" data-flux-loading-indicator>\n
                <svg class="shrink-0 [:where(&amp;)]:size-4 animate-spin" data-flux-icon xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true" data-slot="icon">\n
    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>\n
    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>\n
</svg>\n
                    </div>\n
        \n
        \n
                    \n
            \n
            <span>Daftar Afiliator</span>\n
    </button>\n
                </form>\n
            </div>\n
        </section>\n
    <!--[if ENDBLOCK]><![endif]--></div>\n
        </main>\n
\n
        <footer class="mt-8 border-t border-deep-violet/15 bg-ink-slate text-white">\n
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">\n
                <div class="space-y-3 sm:col-span-2">\n
                    <a href="http://localhost:8000" class="inline-flex items-center gap-2.5 text-white" wire:navigate>\n
                        <span class="flex size-9 shrink-0 items-center justify-center">\n
                            <img\n
    src="http://localhost:8000/images/logo-aqila-white.png"\n
    alt="Aqila Persada"\n
    decoding="async"\n
    class="object-contain size-full scale-[1.1] object-contain"\n
/>                        </span>\n
                        <span class="leading-tight">\n
                            <span class="block text-base font-extrabold tracking-tight">Aqila Persada</span>\n
                            <span class="block text-xs font-medium text-light-mint">Terarah &middot; Terlatih &middot; Terukur</span>\n
                        </span>\n
                    </a>\n
                    <p class="max-w-md text-sm leading-relaxed text-white/75">\n
                        Layanan bimbingan belajar tatap muka kelas reguler di cabang resmi dan privat ke rumah, dilengkapi pemantauan jadwal, kehadiran mentor, serta rapor digital ber-QR.\n
                    </p>\n
\n
                                    </div>\n
\n
                <div class="space-y-3">\n
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Navigasi</p>\n
                    <ul class="space-y-2 text-sm text-white/80">\n
                        <li><a href="http://localhost:8000" class="transition hover:text-light-mint" wire:navigate>Beranda</a></li>\n
                        <li><a href="http://localhost:8000/pesan" class="transition hover:text-light-mint" wire:navigate>Pesan Kelas</a></li>\n
                        <li><a href="http://localhost:8000/cabang" class="transition hover:text-light-mint" wire:navigate>Cabang &amp; Jadwal</a></li>\n
                        <li><a href="http://localhost:8000/blog" class="transition hover:text-light-mint" wire:navigate>Blog &amp; Artikel</a></li>\n
                        <li><a href="http://localhost:8000/faq" class="transition hover:text-light-mint" wire:navigate>FAQ &amp; Testimoni</a></li>\n
                    </ul>\n
                </div>\n
\n
                <div class="space-y-3">\n
                    <p class="text-xs font-bold uppercase tracking-wider text-light-mint">Informasi</p>\n
                                            <p class="text-sm leading-relaxed text-white/65">\n
                            Informasi resmi tambahan akan ditampilkan di sini setelah diterbitkan.\n
                        </p>\n
                                    </div>\n
            </div>\n
            <div class="border-t border-white/10 px-4 py-4 text-center text-xs text-white/65">\n
                &copy; 2026 Aqila Persada. Seluruh hak cipta dilindungi.\n
            </div>\n
        </footer>\n
\n
        <div\n
            x-data="{ visible: false }"\n
            x-init="visible = window.scrollY > 420"\n
            @scroll.window.passive="visible = window.scrollY > 420"\n
            x-on:livewire:navigated.window="visible = window.scrollY > 420"\n
            class="pointer-events-none fixed right-4 bottom-4 z-40 flex flex-col items-end gap-2.5 sm:right-6 sm:bottom-6"\n
        >\n
                        <button\n
                type="button"\n
                x-show="visible"\n
                x-cloak\n
                x-transition:enter="transition ease-out duration-200"\n
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"\n
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"\n
                x-transition:leave="transition ease-in duration-150"\n
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"\n
                x-transition:leave-end="opacity-0 translate-y-2 scale-95"\n
                @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"\n
                aria-label="Kembali ke atas"\n
                title="Kembali ke atas"\n
                class="pointer-events-auto inline-flex size-11 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-deep-violet text-white shadow-lg shadow-deep-violet/25 transition duration-200 hover:-translate-y-0.5 hover:bg-aqila-purple focus:outline-hidden focus-visible:ring-2 focus-visible:ring-persada-green focus-visible:ring-offset-2 active:scale-95"\n
            >\n
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">\n
                    <path fill-rule="evenodd" d="M10 17a.75.75 0 0 1-.75-.75V5.612L5.29 9.77a.75.75 0 0 1-1.08-1.04l5.25-5.5a.75.75 0 0 1 1.08 0l5.25 5.5a.75.75 0 1 1-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0 1 10 17Z" clip-rule="evenodd" />\n
                </svg>\n
            </button>\n
        </div>\n
        <div x-persist="toast">\n
            <ui-toast-group x-data x-on:toast-show.document="$el.showToast($event.detail)" popover="manual" position="bottom end"  wire:ignore>\n
    <ui-toast x-data x-on:toast-show.document="! $el.closest('ui-toast-group') && $el.showToast($event.detail)" popover="manual" position="bottom end" wire:ignore>\n
    <template>\n
        <div class="group/toast max-w-sm in-[ui-toast-group]:max-w-auto in-[ui-toast-group]:w-xs sm:in-[ui-toast-group]:w-sm" data-variant=""  data-flux-toast-dialog>\n
            <div class="p-2 flex rounded-xl shadow-lg bg-white border border-zinc-200 border-b-zinc-300/80 dark:bg-zinc-700 dark:border-zinc-600 group-data-invert/toast:bg-zinc-800 group-data-invert/toast:border-zinc-700 dark:group-data-invert/toast:bg-white dark:group-data-invert/toast:border-zinc-200 dark:group-data-invert/toast:border-b-zinc-300/80">\n
                <div class="flex-1 flex items-start gap-4 has-data-flux-toast-action:gap-2 overflow-hidden">\n
                    <div class="flex-1 py-1.5 ps-2.5 flex gap-2">\n
                        \n
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="hidden [[data-flux-toast-dialog][data-variant=success]_&]:block shrink-0 mt-0.5 size-4 text-lime-600 dark:text-lime-400">\n
                            <path fill-rule="evenodd" d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14Zm3.844-8.791a.75.75 0 0 0-1.188-.918l-3.7 4.79-1.649-1.833a.75.75 0 1 0-1.114 1.004l2.25 2.5a.75.75 0 0 0 1.15-.043l4.25-5.5Z" clip-rule="evenodd" />\n
                        </svg>\n
\n
                        \n
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="hidden [[data-flux-toast-dialog][data-variant=warning]_&]:block shrink-0 mt-0.5 size-4 text-amber-500 dark:text-amber-400">\n
                            <path fill-rule="evenodd" d="M6.701 2.25c.577-1 2.02-1 2.598 0l5.196 9a1.5 1.5 0 0 1-1.299 2.25H2.804a1.5 1.5 0 0 1-1.3-2.25l5.197-9ZM8 4a.75.75 0 0 1 .75.75v3a.75.75 0 1 1-1.5 0v-3A.75.75 0 0 1 8 4Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />\n
                        </svg>\n
\n
                        \n
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="hidden [[data-flux-toast-dialog][data-variant=info]_&]:block shrink-0 mt-0.5 size-4 text-cyan-500 dark:text-cyan-400">\n
                            <path fill-rule="evenodd" d="M15 8A7 7 0 1 1 1 8a7 7 0 0 1 14 0ZM9 5a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM6.75 8a.75.75 0 0 0 0 1.5h.75v1.75a.75.75 0 0 0 1.5 0v-2.5A.75.75 0 0 0 8.25 8h-1.5Z" clip-rule="evenodd" />\n
                        </svg>\n
\n
                        \n
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="hidden [[data-flux-toast-dialog][data-variant=danger]_&]:block shrink-0 mt-0.5 size-4 text-rose-500 dark:text-rose-400">\n
                            <path fill-rule="evenodd" d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14ZM8 4a.75.75 0 0 1 .75.75v3a.75.75 0 0 1-1.5 0v-3A.75.75 0 0 1 8 4Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />\n
                        </svg>\n
\n
                        <div>\n
                            \n
                            <div class="font-medium text-sm text-zinc-800 dark:text-white group-data-invert/toast:text-white dark:group-data-invert/toast:text-zinc-800 [&:not(:empty)+div]:font-normal [&:not(:empty)+div]:text-zinc-500 [&:not(:empty)+div]:dark:text-zinc-300 group-data-invert/toast:[&:not(:empty)+div]:text-zinc-300 dark:group-data-invert/toast:[&:not(:empty)+div]:text-zinc-500 [&:not(:empty)]:pb-2"><slot name="heading"></slot></div>\n
\n
                            \n
                            <div class="font-medium text-sm text-zinc-800 dark:text-white group-data-invert/toast:text-white dark:group-data-invert/toast:text-zinc-800"><slot name="text"></slot></div>\n
\n
                            \n
                            <template name="link">\n
                                <a class="block mt-2 font-medium text-sm text-[var(--color-accent-content)] decoration-[color-mix(in_oklab,var(--color-accent-content),transparent_80%)] underline underline-offset-[6px] hover:decoration-current group-data-invert/toast:text-white group-data-invert/toast:decoration-white/20 dark:group-data-invert/toast:text-zinc-800 dark:group-data-invert/toast:decoration-zinc-800/20"><slot name="text"></slot></a>\n
                            </template>\n
                        </div>\n
                    </div>\n
\n
                    <div class="flex items-center gap-1">\n
                        \n
                        <template name="action">\n
                            <div class="flex items-center" data-flux-toast-action>\n
                                <button type="button" data-flux-toast-action-button class="relative inline-flex h-8 items-center justify-center gap-2 whitespace-nowrap rounded-md bg-zinc-800/5 px-3 text-sm font-medium text-zinc-800 hover:bg-zinc-800/10 data-loading:pointer-events-none dark:bg-white/10 dark:text-white dark:hover:bg-white/20 group-data-invert/toast:bg-white/10 group-data-invert/toast:text-white group-data-invert/toast:hover:bg-white/20 dark:group-data-invert/toast:bg-zinc-800/5 dark:group-data-invert/toast:text-zinc-800 dark:group-data-invert/toast:hover:bg-zinc-800/10 [&[data-loading]_[data-flux-toast-action-label]]:opacity-0 [&[data-loading]_[data-flux-loading-indicator]]:opacity-100">\n
                                    <span class="transition-opacity" data-flux-toast-action-label></span>\n
                                    <span class="absolute inset-0 flex items-center justify-center opacity-0 transition-opacity" data-flux-loading-indicator>\n
                                        <svg class="size-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">\n
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>\n
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>\n
                                        </svg>\n
                                    </span>\n
                                </button>\n
\n
                                <a data-flux-toast-action-link class="inline-flex h-8 items-center justify-center gap-2 whitespace-nowrap rounded-md bg-zinc-800/5 px-3 text-sm font-medium text-zinc-800 hover:bg-zinc-800/10 dark:bg-white/10 dark:text-white dark:hover:bg-white/20 group-data-invert/toast:bg-white/10 group-data-invert/toast:text-white group-data-invert/toast:hover:bg-white/20 dark:group-data-invert/toast:bg-zinc-800/5 dark:group-data-invert/toast:text-zinc-800 dark:group-data-invert/toast:hover:bg-zinc-800/10">\n
                                    <span data-flux-toast-action-label></span>\n
                                </a>\n
                            </div>\n
                        </template>\n
\n
                        \n
                        <ui-close class="flex items-center">\n
                            <button type="button" class="inline-flex items-center font-medium justify-center gap-2 truncate disabled:opacity-50 dark:disabled:opacity-75 disabled:cursor-default h-8 text-sm rounded-md w-8 bg-transparent hover:bg-zinc-800/5 dark:hover:bg-white/15 text-zinc-400 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-white group-data-invert/toast:hover:bg-white/15 group-data-invert/toast:hover:text-white dark:group-data-invert/toast:hover:bg-zinc-800/5 dark:group-data-invert/toast:hover:text-zinc-800" as="button">\n
                                <div>\n
                                    <svg class="[:where(&)]:size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" data-slot="icon">\n
                                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"></path>\n
                                    </svg>\n
                                </div>\n
                            </button>\n
                        </ui-close>\n
                    </div>\n
                </div>\n
            </div>\n
        </div>\n
    </template>\n
</ui-toast>\n
</ui-toast-group>\n
        </div>\n
\n
        <script src="http://localhost:8000/flux/flux.js?id=e3842fc3" data-navigate-once></script>\n
    <!-- Livewire Scripts -->\n
<script src="http://localhost:8000/livewire-dbf3f38c/livewire.js?id=13d63228"   data-csrf="NDv4NNIW0jxCVWQ8yfYC7tnxtQB7VrNUiM4Q8Rt3" data-module-url="http://localhost:8000/livewire-dbf3f38c" data-update-uri="http://localhost:8000/livewire-dbf3f38c/update" data-navigate-once="true"></script>\n
</body>\n
</html>\n


  Not to contain: href="http://localhost:8000/siswa"

  at tests\Feature\RoleDashboardAndNavigationTest.php:127
    123▕     $this->actingAs($affiliate)
    124▕         ->get(route('student.affiliate'))
    125▕         ->assertOk()
    126▕         ->assertSee('Portal Afiliator')
  ➜ 127▕         ->assertDontSee('href="'.route('student.dashboard').'"', false)
    128▕         ->assertDontSee('Portal Mentor');
    129▕ 
    130▕     $this->actingAs($affiliate)
    131▕         ->get(route('student.dashboard'))


  Tests:    1 failed, 167 passed (1672 assertions)
  Duration: 106.69s

Script @php -d memory_limit=1G vendor/bin/pest handling the test event returned with error code 1
exit_code=1
