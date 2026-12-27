# Hasil Patch Settings & Layout Role

## Patch Status
OK: resources\views\pages\settings\⚡security.blade.php
OK: resources\views\pages\settings\⚡appearance.blade.php
OK: resources\views\layouts\public.blade.php
OK: resources\views\layouts\app\sidebar.blade.php
OK: resources\views\layouts\app\header.blade.php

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
  ✓ it returns zero distance and fee for identical coordinates                                                                                                                                           0.93s  
  ✓ it applies default 1.3 correction factor when settings are absent                                                                                                                                    0.09s  
  ✓ it reads correction factor, rate per km, and free radius from settings table                                                                                                                         0.11s  
  ✓ it charges zero fee when corrected distance is within free radius                                                                                                                                    0.09s  
  ✓ it rounds billable_km up and avoids floating-point drift on exact free radius boundaries                                                                                                             0.09s  

   PASS  Tests\Unit\ExampleTest
  ✓ that true is true                                                                                                                                                                                    0.01s  

   PASS  Tests\Feature\AdminCmsTest
  ✓ it restricts website content resources strictly to owner and active content staff                                                                                                                   13.09s  
  ✓ it allows content staff to create and update posts with auto-slug and public thumbnail                                                                                                               0.69s  
  ✓ it manages site pages, FAQs/testimonials, and announcements                                                                                                                                          0.76s  

   PASS  Tests\Feature\AdminDashboardAndPublicContentTest
  ✓ it runs DatabaseSeeder idempotently and seeds roles and foundation settings                                                                                                                          0.15s  
  ✓ it enforces role visibility on admin dashboard widgets and removes FilamentInfoWidget                                                                                                                1.47s  
  ✓ it renders accurate metrics and recent activity rows in dashboard widgets                                                                                                                            0.22s  
  ✓ it filters public CMS content accurately via model scopes and PublicContentService                                                                                                                   0.15s  

   PASS  Tests\Feature\AdminOperationsTest
  ✓ it enforces role-based HTTP access for daily operations resources                                                                                                                                    0.81s  
  ✓ it handles complaint review and reschedule or manual resolution workflows                                                                                                                            1.59s  
  ✓ it allows owner to manage materials with private disk uploads while staff is read-only                                                                                                               0.49s  
  ✓ it displays student reports read-only for owner and staff                                                                                                                                            0.20s  

   PASS  Tests\Feature\AdminSystemTest
  ✓ it enforces role-based HTTP access for orders, sessions, and admin system resources                                                                                                                  1.11s  
  ✓ it displays orders and class sessions read-only with formatted currency and duration flags                                                                                                           0.25s  
  ✓ it manages user blocking, unblocking, and role updates with activity logs and self-lockout protection                                                                                                0.59s  
  ✓ it allows owner to create and update notification templates                                                                                                                                          0.32s  

   PASS  Tests\Feature\AdminVerificationTest
  ✓ it allows owner to approve and reject pending mentor profiles via Filament actions                                                                                                                   0.32s  
  ✓ it rejects approving a pending mentor whose user account is blocked                                                                                                                                  0.11s  
  ✓ it serves mentor private documents with authorization, nosniff, and path traversal protection                                                                                                        0.18s  
  ✓ it manages full branch verification lifecycle and auto-closes classes on revoke                                                                                                                      0.90s  
  ✓ it validates branch class capacity and parent branch approval before approving, rejecting, or closing                                                                                                0.51s  
  ✓ it requires manual confirmation for duplicate affiliate accounts and handles reject, block, and unblock                                                                                              0.74s  
  ✓ it enforces read-only access for staf_jaga and blocks unauthorized roles across verification resources                                                                                               0.54s  

   PASS  Tests\Feature\Auth\AuthenticationTest
  ✓ login screen can be rendered                                                                                                                                                                         4.96s  
  ✓ users can authenticate using the login screen                                                                                                                                                        0.14s  
  ✓ users can not authenticate with invalid password                                                                                                                                                     0.32s  
  ✓ users with two factor enabled are redirected to two factor challenge                                                                                                                                 0.11s  
  ✓ users can logout                                                                                                                                                                                     0.10s  

   PASS  Tests\Feature\Auth\EmailVerificationTest
  ✓ email verification screen can be rendered                                                                                                                                                            0.43s  
  ✓ unverified users are redirected to the email verification prompt                                                                                                                                     0.17s  
  ✓ email can be verified                                                                                                                                                                                0.15s  
  ✓ email is not verified with invalid hash                                                                                                                                                              0.10s  
  ✓ already verified user visiting verification link is redirected without firing event again                                                                                                            0.09s  

   PASS  Tests\Feature\Auth\PasswordConfirmationTest
  ✓ confirm password screen can be rendered                                                                                                                                                              1.24s  

   PASS  Tests\Feature\Auth\PasswordResetTest
  ✓ reset password link screen can be rendered                                                                                                                                                           0.60s  
  ✓ reset password link can be requested                                                                                                                                                                 0.39s  
  ✓ reset password screen can be rendered                                                                                                                                                                0.99s  
  ✓ password can be reset with valid token                                                                                                                                                               0.41s  

   PASS  Tests\Feature\Auth\RegistrationTest
  ✓ registration screen can be rendered                                                                                                                                                                  0.70s  
  ✓ new users can register                                                                                                                                                                               1.56s  

   PASS  Tests\Feature\Auth\TwoFactorChallengeTest
  ✓ two factor challenge redirects to login when not authenticated                                                                                                                                       0.13s  
  ✓ two factor challenge can be rendered                                                                                                                                                                 0.10s  

   PASS  Tests\Feature\BookingPageTest
  ✓ it saves guest choices to booking draft session and restores them on revisit                                                                                                                         3.99s  
  ✓ it preserves booking draft and redirects back to booking page after Fortify email login                                                                                                              0.14s  
  ✓ it allows authenticated user to book a regular package via Livewire and clears draft                                                                                                                 0.25s  
  ✓ it allows authenticated user to book a private package with server-computed distance fee                                                                                                             0.26s  
  ✓ it shows temporary hold warning when account is blocked or reaches open invoice limit                                                                                                                0.15s  

   PASS  Tests\Feature\BookingServiceTest
  ✓ it creates a regular booking atomically, ignores tampered prices, increments seat, creates weekly sessions, and normalizes phone_wa                                                                  0.14s  
  ✓ it rejects regular booking when class capacity is full                                                                                                                                               0.11s  
  ✓ it calculates private booking distance from selected mentor coordinates and falls back to central branch                                                                                             0.13s  
  ✓ it blocks booking for blocked accounts and when open invoice limit is reached                                                                                                                        0.13s  
  ✓ it validates affiliate codes and rejects self-referrals or unapproved codes                                                                                                                          0.12s  
  ✓ it rejects invalid Indonesian WhatsApp numbers                                                                                                                                                       0.10s  
  ✓ it enforces InvoicePolicy and OrderPolicy private address visibility rules                                                                                                                           0.13s  
  ✓ it rejects private booking when student location exceeds mentor service radius                                                                                                                       0.11s  
  ✓ it matches approved affiliate codes case-insensitively with surrounding whitespace                                                                                                                   0.13s  
  ✓ it enforces StudentReportPolicy create rules for approved mentors and owner                                                                                                                          0.12s  

   PASS  Tests\Feature\DashboardTest
  ✓ guests are redirected to the login page                                                                                                                                                              0.15s  
  ✓ authenticated users can visit the dashboard                                                                                                                                                          0.15s  

   PASS  Tests\Feature\ExampleTest
  ✓ returns a successful response                                                                                                                                                                        4.31s  

   PASS  Tests\Feature\ExpireInvoicesCommandTest
  ✓ it expires overdue pending invoices, releases seats, cancels sessions, increments unpaid_fail_count, and skips paused waiting_verification invoices                                                  0.16s  

   PASS  Tests\Feature\FinancePayoutTest
  ✓ it redirects /afiliator portal appropriately for guests and authenticated users                                                                                                                      0.11s  
  ✓ it enforces role-based access for finance payout resources in Filament                                                                                                                               0.58s  
  ✓ it handles affiliate commission eligible, pay, cancel, and blocks invalid transitions via Filament and service                                                                                       0.60s  
  ✓ it creates mentor payouts with validation, handles hold/release/pay workflow, and secures private proof                                                                                              0.80s  

   PASS  Tests\Feature\GoogleAuthTest
  ✓ it redirects back to login with error when Google OAuth credentials are not configured                                                                                                               0.15s  
  ✓ it redirects to Google OAuth provider when configured                                                                                                                                                0.14s  
  ✓ it creates a new siswa user, links social_accounts, preserves booking draft, and redirects to intended booking route                                                                                 0.13s  
  ✓ it links Google account to existing user by email and blocks login for blocked users                                                                                                                 0.12s  
  ✓ it handles invalid OAuth state gracefully without returning 500                                                                                                                                      0.16s  
  ✓ it rejects unverified Google email for a new user                                                                                                                                                    0.11s  
  ✓ it rejects linking an unverified Google email to an existing user                                                                                                                                    0.11s  
  ✓ it rejects Google login and linking for an existing user with two-factor authentication enabled                                                                                                      0.11s  
  ✓ it rejects Google login for an already-linked account with two-factor authentication enabled                                                                                                         0.11s  

   PASS  Tests\Feature\InvoiceNotificationIntegrationTest
  ✓ it sends invoice_created_email after booking commit with invoice variables and skips when template is inactive                                                                                       0.17s  
  ✓ it keeps committed booking intact and logs warning when email delivery throws                                                                                                                        0.13s  
  ✓ it sends invoice_paid_email once on settlement and skips duplicate or paid-after-expiry calls                                                                                                        0.13s  
  ✓ it sends invoice_expired_email only for expired pending invoices and skips paused waiting_verification invoices                                                                                      0.12s  
  ✓ it shows status-aware WhatsApp invoice action and branchClass title on admin ViewOrder page                                                                                                          0.19s  

   PASS  Tests\Feature\LaunchChecklistPageTest
  ✓ it allows only pemilik to access the launch checklist page                                                                                                                                           0.30s  
  ✓ it flags missing launch requirements and hides secret values from rendered output                                                                                                                    0.17s  
  ✓ it marks system ready when required items pass while warning on zero defaults and log mailer                                                                                                         0.15s  
  ✓ it rejects invalid numeric and json values in required settings                                                                                                                                      0.11s  

   PASS  Tests\Feature\ManualTransferNotificationTest
  ✓ it sends manual_proof_underpaid_email after commit with proof amounts, note, and shifted WIB deadline                                                                                                1.61s  
  ✓ it sends manual_proof_rejected_email and skips sending when payment validation fails                                                                                                                 0.50s  
  ✓ it keeps committed rejection and logs warning when email sending throws                                                                                                                              0.36s  
  ✓ it shows status-aware WhatsApp buttons on ViewManualTransferProof without misleading fallback                                                                                                        0.43s  
  ✓ it tracks manual proof notification templates in launch readiness report                                                                                                                             0.13s  
  ✓ it queues invoice_paid_email only after approve succeeds and skips when payment does not match                                                                                                       0.52s  

   PASS  Tests\Feature\ManualTransferTest
  ✓ it stores manual transfer proof on local private disk, pauses deadline, and enforces proof access authorization                                                                                      0.25s  
  ✓ it handles approve action cleanly and activates order                                                                                                                                                0.35s  
  ✓ it handles underpaid -> remaining manual upload -> approved flow and keeps deadline shifted forward                                                                                                  0.59s  
  ✓ it handles reject proof action and restores invoice deadline                                                                                                                                         0.38s  
  ✓ it rejects approve, underpaid, and reject actions when payment does not match invoice                                                                                                                0.67s  

   PASS  Tests\Feature\MentorPortalTest
  ✓ it redirects guests to login, limits mentor work routes to mentors, and keeps mentor application open for web users                                                                                  6.14s  
  ✓ it handles mentor profile submission, private document storage, duplicate prevention, and reapply after rejection                                                                                    0.38s  
  ✓ it limits each approved mentor to one independent branch and validates regular class proposals                                                                                                       0.55s  
  ✓ it enforces paid-only private address visibility and runs full session execution with GPS radius and duration flagging                                                                               0.49s  
  ✓ it requires private no-show proof photo when student is absent and restricts photo access                                                                                                            0.31s  
  ✓ it issues QR reports only for assigned paid orders and displays mentor payouts accurately                                                                                                            0.30s  

   PASS  Tests\Feature\NotificationTemplateAndConfigTest
  ✓ it uses Asia/Jakarta as default application timezone                                                                                                                                                 0.13s  
  ✓ it renders active notification templates with single and double brace placeholders                                                                                                                   0.15s  
  ✓ it builds normalized WhatsApp URLs only for valid Indonesian numbers and active whatsapp templates                                                                                                   0.14s  
  ✓ it sends plain-text template emails via Mailable and guards invalid recipients or wrong channels                                                                                                     0.11s  
  ✓ it renders app header layout without starter kit links and respects user roles                                                                                                                       6.23s  
  ✓ it implements ShouldQueue on TemplateNotificationMail and stores a database queue job                                                                                                                0.15s  

   PASS  Tests\Feature\NotificationTemplateSeederTest
  ✓ it seeds all 10 active notification templates idempotently and passes launch readiness checks                                                                                                        0.13s  
  ✓ it preserves existing customized templates when re-run                                                                                                                                               0.11s  

   PASS  Tests\Feature\PaymentShowTest
  ✓ it authorizes invoice view strictly for owner, redirects guests, and denies other students                                                                                                           0.16s  

   PASS  Tests\Feature\PublicSiteTest
  ✓ it renders home page with active packages, published CMS items, and active announcements only                                                                                                        0.18s  
  ✓ it filters blog index by category and protects unpublished or future blog posts with 404                                                                                                             1.25s  
  ✓ it displays only approved branches and approved classes with accurate seat counts                                                                                                                    0.54s  
  ✓ it renders FAQ and static pages while blocking unpublished pages and sanitizing HTML                                                                                                                 0.70s  

   PASS  Tests\Feature\ReportQrTest
  ✓ it generates a secure token, verification url, and valid svg qr code                                                                                                                                 0.18s  
  ✓ it shows public report verification without leaking private contact or address data                                                                                                                  0.13s  
  ✓ it returns 404 for unknown report verification tokens                                                                                                                                                0.11s  
  ✓ it authorizes qr svg downloads strictly for paid owners and assigned mentors                                                                                                                         0.19s  
  ✓ it blocks student from downloading report qr before invoice is paid                                                                                                                                  0.13s  

   PASS  Tests\Feature\RoleDashboardAndNavigationTest
  ✓ it redirects guests away from dashboard to login                                                                                                                                                     0.13s  
  ✓ it routes students strictly to student area and blocks Filament admin panel                                                                                                                          0.75s  
  ✓ it routes mentors to mentor portal and blocks Filament admin panel                                                                                                                                   0.25s  
  ✓ it routes affiliate-only users to affiliate portal and blocks Filament admin panel                                                                                                                   1.01s  
  ✓ it keeps admin roles strictly inside Filament and shows blocked notice cleanly                                                                                                                       3.72s  
  ✓ it renders dynamic page titles on blog and static pages without leaking to subsequent requests                                                                                                       0.20s  

   PASS  Tests\Feature\Settings\ProfileUpdateTest
  ✓ profile page is displayed                                                                                                                                                                            1.27s  
  ✓ profile information can be updated                                                                                                                                                                   0.18s  
  ✓ email is stored in lowercase so the user can still log in                                                                                                                                            0.15s  
  ✓ email must be unique regardless of case                                                                                                                                                              0.13s  
  ✓ email verification status is unchanged when email address is unchanged                                                                                                                               0.17s  
  ✓ user can delete their account                                                                                                                                                                        0.13s  
  ✓ correct password must be provided to delete account                                                                                                                                                  0.12s  

   PASS  Tests\Feature\Settings\SecurityTest
  ✓ security settings page can be rendered                                                                                                                                                               2.39s  
  ✓ security settings page requires password confirmation when enabled                                                                                                                                   0.15s  
  ✓ security settings page renders without two factor when feature is disabled                                                                                                                           0.13s  
  ✓ two factor authentication disabled when confirmation abandoned between requests                                                                                                                      0.15s  
  ✓ two factor setup does not reveal the secret when already enabled                                                                                                                                     0.12s  
  ✓ recovery codes are only loaded when requested                                                                                                                                                        0.48s  
  ✓ password can be updated                                                                                                                                                                              0.19s  
  ✓ correct password must be provided to update password                                                                                                                                                 0.16s  

   PASS  Tests\Feature\StudentDashboardTest
  ✓ it redirects guests away from all student dashboard routes with ('student.dashboard')                                                                                                                0.12s  
  ✓ it redirects guests away from all student dashboard routes with ('student.sessions')                                                                                                                 0.13s  
  ✓ it redirects guests away from all student dashboard routes with ('student.tracking')                                                                                                                 0.11s  
  ✓ it redirects guests away from all student dashboard routes with ('student.invoices')                                                                                                                 0.11s  
  ✓ it redirects guests away from all student dashboard routes with ('student.materials')                                                                                                                0.16s  
  ✓ it redirects guests away from all student dashboard routes with ('student.complaints')                                                                                                               0.16s  
  ✓ it redirects guests away from all student dashboard routes with ('student.affiliate')                                                                                                                0.14s  
  ✓ it renders student dashboard summary for locked and unlocked payment states                                                                                                                          0.17s  
  ✓ it lists only the authenticated student invoices including paused status                                                                                                                             0.49s  
  ✓ it keeps materials and reports locked before payment and unlocks matching content after payment                                                                                                      0.74s  
  ✓ it shows empty state when no paid private session is departing and renders latest tracking coordinates when active                                                                                   0.65s  
  ✓ it prefills affiliate code on booking page from ref query parameter                                                                                                                                  0.16s  

   PASS  Tests\Feature\StudentOperationsTest
  ✓ it reschedules a paid active session and resets mentor response to pending                                                                                                                           0.12s  
  ✓ it rejects rescheduling for unpaid orders, past dates, completed sessions, and other students                                                                                                        0.13s  
  ✓ it cancels a session without internal refund and validates reason and ownership                                                                                                                      0.12s  
  ✓ it creates a mentor change complaint and validates complaint ownership and session match                                                                                                             0.13s  
  ✓ it handles affiliate application, duplicate bank account flagging, and rejected resubmission cleanly                                                                                                 0.12s  
  ✓ it supports session rescheduling, complaint submission, and affiliate ui through livewire pages                                                                                                      2.09s  

   PASS  Tests\Feature\XenditPaymentTest
  ✓ it creates a Xendit invoice via Http::fake with Basic Auth and reuses pending invoice                                                                                                                0.29s  
  ✓ it processes Xendit webhook without CSRF token, rejects bad callback token, and settles idempotently with affiliate commission                                                                       0.13s  
  ✓ it does not reactivate an expired invoice when a late Xendit PAID webhook arrives                                                                                                                    0.12s  
  ✓ it ignores Xendit webhook when the matched payment method is not Xendit                                                                                                                              0.12s  
  ✓ it does not settle an invoice when Xendit PAID webhook omits payment amount                                                                                                                          0.15s  
  ✓ it does not settle an invoice when Xendit SETTLED webhook reports an underpaid amount                                                                                                                0.12s  

  Tests:    168 passed (1676 assertions)
  Duration: 98.67s
exit_code=0
