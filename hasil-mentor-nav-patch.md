## Patch Status
OK: resources/views/components/mentor-nav.blade.php
OK: tests/Feature/RoleDashboardAndNavigationTest.php  
## view:clear  

   INFO  Compiled views cleared successfully.  

  
## pint  

  .

  ──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────── Laravel  
    PASS   ............................................................................................................................................................................................ 1 file  


pint_exit=0
  
## composer test  

  [37;44m INFO [39;49m Configuration cache cleared successfully.  


  ............................................................................................................................................................................................................
  .........................................................................

  ──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────── Laravel  
    PASS   ......................................................................................................................................................................................... 277 files  

Note: Using configuration file D:\aqila-persada\phpstan.neon.
   0/237 [>---------------------------]   0%[1G[2K 237/237 [============================] 100%


 [OK] No errors                                                                                                         


  [30;42;1m PASS [39;49;22m[39m Tests\Unit\DistanceServiceTest[39m
  [32;1m✓[39;22m[90m [39m[90mit returns zero distance and fee for identical coordinates[39m[90m                                                                                                                                          [39m [90m0.93s[39m  
  [32;1m✓[39;22m[90m [39m[90mit applies default 1.3 correction factor when settings are absent[39m[90m                                                                                                                                   [39m [90m0.09s[39m  
  [32;1m✓[39;22m[90m [39m[90mit reads correction factor, rate per km, and free radius from settings table[39m[90m                                                                                                                        [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mit charges zero fee when corrected distance is within free radius[39m[90m                                                                                                                                   [39m [90m0.09s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rounds billable_km up and avoids floating-point drift on exact free radius boundaries[39m[90m                                                                                                            [39m [90m0.09s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Unit\ExampleTest[39m
  [32;1m✓[39;22m[90m [39m[90mthat true is true[39m[90m                                                                                                                                                                                   [39m [90m0.01s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminCmsTest[39m
  [32;1m✓[39;22m[90m [39m[90mit restricts website content resources strictly to owner and active content staff[39m[90m                                                                                                                  [39m [90m14.65s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows content staff to create and update posts with auto-slug and public thumbnail[39m[90m                                                                                                              [39m [90m0.69s[39m  
  [32;1m✓[39;22m[90m [39m[90mit manages site pages, FAQs/testimonials, and announcements[39m[90m                                                                                                                                         [39m [90m0.72s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminDashboardAndPublicContentTest[39m
  [32;1m✓[39;22m[90m [39m[90mit runs DatabaseSeeder idempotently and seeds roles and foundation settings[39m[90m                                                                                                                         [39m [90m0.19s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces role visibility on admin dashboard widgets and removes FilamentInfoWidget[39m[90m                                                                                                               [39m [90m1.66s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders accurate metrics and recent activity rows in dashboard widgets[39m[90m                                                                                                                           [39m [90m0.65s[39m  
  [32;1m✓[39;22m[90m [39m[90mit filters public CMS content accurately via model scopes and PublicContentService[39m[90m                                                                                                                  [39m [90m0.15s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminOperationsTest[39m
  [32;1m✓[39;22m[90m [39m[90mit enforces role-based HTTP access for daily operations resources[39m[90m                                                                                                                                   [39m [90m0.82s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles complaint review and reschedule or manual resolution workflows[39m[90m                                                                                                                           [39m [90m1.65s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows owner to manage materials with private disk uploads while staff is read-only[39m[90m                                                                                                              [39m [90m0.58s[39m  
  [32;1m✓[39;22m[90m [39m[90mit displays student reports read-only for owner and staff[39m[90m                                                                                                                                           [39m [90m0.20s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminSystemTest[39m
  [32;1m✓[39;22m[90m [39m[90mit enforces role-based HTTP access for orders, sessions, and admin system resources[39m[90m                                                                                                                 [39m [90m1.08s[39m  
  [32;1m✓[39;22m[90m [39m[90mit displays orders and class sessions read-only with formatted currency and duration flags[39m[90m                                                                                                          [39m [90m0.24s[39m  
  [32;1m✓[39;22m[90m [39m[90mit manages user blocking, unblocking, and role updates with activity logs and self-lockout protection[39m[90m                                                                                               [39m [90m0.58s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows owner to create and update notification templates[39m[90m                                                                                                                                         [39m [90m0.32s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\AdminVerificationTest[39m
  [32;1m✓[39;22m[90m [39m[90mit allows owner to approve and reject pending mentor profiles via Filament actions[39m[90m                                                                                                                  [39m [90m0.30s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects approving a pending mentor whose user account is blocked[39m[90m                                                                                                                                 [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit serves mentor private documents with authorization, nosniff, and path traversal protection[39m[90m                                                                                                       [39m [90m0.21s[39m  
  [32;1m✓[39;22m[90m [39m[90mit manages full branch verification lifecycle and auto-closes classes on revoke[39m[90m                                                                                                                     [39m [90m0.79s[39m  
  [32;1m✓[39;22m[90m [39m[90mit validates branch class capacity and parent branch approval before approving, rejecting, or closing[39m[90m                                                                                               [39m [90m0.51s[39m  
  [32;1m✓[39;22m[90m [39m[90mit requires manual confirmation for duplicate affiliate accounts and handles reject, block, and unblock[39m[90m                                                                                             [39m [90m0.82s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces read-only access for staf_jaga and blocks unauthorized roles across verification resources[39m[90m                                                                                              [39m [90m0.48s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\AuthenticationTest[39m
  [32;1m✓[39;22m[90m [39m[90mlogin screen can be rendered[39m[90m                                                                                                                                                                        [39m [90m6.02s[39m  
  [32;1m✓[39;22m[90m [39m[90musers can authenticate using the login screen[39m[90m                                                                                                                                                       [39m [90m0.15s[39m  
  [32;1m✓[39;22m[90m [39m[90musers can not authenticate with invalid password[39m[90m                                                                                                                                                    [39m [90m0.31s[39m  
  [32;1m✓[39;22m[90m [39m[90musers with two factor enabled are redirected to two factor challenge[39m[90m                                                                                                                                [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90musers can logout[39m[90m                                                                                                                                                                                    [39m [90m0.10s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\EmailVerificationTest[39m
  [32;1m✓[39;22m[90m [39m[90memail verification screen can be rendered[39m[90m                                                                                                                                                           [39m [90m0.47s[39m  
  [32;1m✓[39;22m[90m [39m[90munverified users are redirected to the email verification prompt[39m[90m                                                                                                                                    [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90memail can be verified[39m[90m                                                                                                                                                                               [39m [90m0.15s[39m  
  [32;1m✓[39;22m[90m [39m[90memail is not verified with invalid hash[39m[90m                                                                                                                                                             [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90malready verified user visiting verification link is redirected without firing event again[39m[90m                                                                                                           [39m [90m0.10s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\PasswordConfirmationTest[39m
  [32;1m✓[39;22m[90m [39m[90mconfirm password screen can be rendered[39m[90m                                                                                                                                                             [39m [90m1.58s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\PasswordResetTest[39m
  [32;1m✓[39;22m[90m [39m[90mreset password link screen can be rendered[39m[90m                                                                                                                                                          [39m [90m0.64s[39m  
  [32;1m✓[39;22m[90m [39m[90mreset password link can be requested[39m[90m                                                                                                                                                                [39m [90m0.36s[39m  
  [32;1m✓[39;22m[90m [39m[90mreset password screen can be rendered[39m[90m                                                                                                                                                               [39m [90m0.96s[39m  
  [32;1m✓[39;22m[90m [39m[90mpassword can be reset with valid token[39m[90m                                                                                                                                                              [39m [90m0.35s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\RegistrationTest[39m
  [32;1m✓[39;22m[90m [39m[90mregistration screen can be rendered[39m[90m                                                                                                                                                                 [39m [90m0.74s[39m  
  [32;1m✓[39;22m[90m [39m[90mnew users can register[39m[90m                                                                                                                                                                              [39m [90m1.67s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Auth\TwoFactorChallengeTest[39m
  [32;1m✓[39;22m[90m [39m[90mtwo factor challenge redirects to login when not authenticated[39m[90m                                                                                                                                      [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mtwo factor challenge can be rendered[39m[90m                                                                                                                                                                [39m [90m0.10s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\BookingPageTest[39m
  [32;1m✓[39;22m[90m [39m[90mit saves guest choices to booking draft session and restores them on revisit[39m[90m                                                                                                                        [39m [90m4.08s[39m  
  [32;1m✓[39;22m[90m [39m[90mit preserves booking draft and redirects back to booking page after Fortify email login[39m[90m                                                                                                             [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows authenticated user to book a regular package via Livewire and clears draft[39m[90m                                                                                                                [39m [90m0.25s[39m  
  [32;1m✓[39;22m[90m [39m[90mit allows authenticated user to book a private package with server-computed distance fee[39m[90m                                                                                                            [39m [90m0.27s[39m  
  [32;1m✓[39;22m[90m [39m[90mit shows temporary hold warning when account is blocked or reaches open invoice limit[39m[90m                                                                                                               [39m [90m0.15s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\BookingServiceTest[39m
  [32;1m✓[39;22m[90m [39m[90mit creates a regular booking atomically, ignores tampered prices, increments seat, creates weekly sessions, and normalizes phone_wa[39m[90m                                                                 [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects regular booking when class capacity is full[39m[90m                                                                                                                                              [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit calculates private booking distance from selected mentor coordinates and falls back to central branch[39m[90m                                                                                            [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit blocks booking for blocked accounts and when open invoice limit is reached[39m[90m                                                                                                                       [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit validates affiliate codes and rejects self-referrals or unapproved codes[39m[90m                                                                                                                         [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects invalid Indonesian WhatsApp numbers[39m[90m                                                                                                                                                      [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces InvoicePolicy and OrderPolicy private address visibility rules[39m[90m                                                                                                                          [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects private booking when student location exceeds mentor service radius[39m[90m                                                                                                                      [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit matches approved affiliate codes case-insensitively with surrounding whitespace[39m[90m                                                                                                                  [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces StudentReportPolicy create rules for approved mentors and owner[39m[90m                                                                                                                         [39m [90m0.12s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\DashboardTest[39m
  [32;1m✓[39;22m[90m [39m[90mguests are redirected to the login page[39m[90m                                                                                                                                                             [39m [90m0.10s[39m  
  [32;1m✓[39;22m[90m [39m[90mauthenticated users can visit the dashboard[39m[90m                                                                                                                                                         [39m [90m0.11s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ExampleTest[39m
  [32;1m✓[39;22m[90m [39m[90mreturns a successful response[39m[90m                                                                                                                                                                       [39m [90m4.51s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ExpireInvoicesCommandTest[39m
  [32;1m✓[39;22m[90m [39m[90mit expires overdue pending invoices, releases seats, cancels sessions, increments unpaid_fail_count, and skips paused waiting_verification invoices[39m[90m                                                 [39m [90m0.16s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\FinancePayoutTest[39m
  [32;1m✓[39;22m[90m [39m[90mit redirects /afiliator portal appropriately for guests and authenticated users[39m[90m                                                                                                                     [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces role-based access for finance payout resources in Filament[39m[90m                                                                                                                              [39m [90m0.52s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles affiliate commission eligible, pay, cancel, and blocks invalid transitions via Filament and service[39m[90m                                                                                      [39m [90m0.54s[39m  
  [32;1m✓[39;22m[90m [39m[90mit creates mentor payouts with validation, handles hold/release/pay workflow, and secures private proof[39m[90m                                                                                             [39m [90m0.84s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\GoogleAuthTest[39m
  [32;1m✓[39;22m[90m [39m[90mit redirects back to login with error when Google OAuth credentials are not configured[39m[90m                                                                                                              [39m [90m0.18s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects to Google OAuth provider when configured[39m[90m                                                                                                                                               [39m [90m0.15s[39m  
  [32;1m✓[39;22m[90m [39m[90mit creates a new siswa user, links social_accounts, preserves booking draft, and redirects to intended booking route[39m[90m                                                                                [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit links Google account to existing user by email and blocks login for blocked users[39m[90m                                                                                                                [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles invalid OAuth state gracefully without returning 500[39m[90m                                                                                                                                     [39m [90m0.15s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects unverified Google email for a new user[39m[90m                                                                                                                                                   [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects linking an unverified Google email to an existing user[39m[90m                                                                                                                                   [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects Google login and linking for an existing user with two-factor authentication enabled[39m[90m                                                                                                     [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects Google login for an already-linked account with two-factor authentication enabled[39m[90m                                                                                                        [39m [90m0.11s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\InvoiceNotificationIntegrationTest[39m
  [32;1m✓[39;22m[90m [39m[90mit sends invoice_created_email after booking commit with invoice variables and skips when template is inactive[39m[90m                                                                                      [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90mit keeps committed booking intact and logs warning when email delivery throws[39m[90m                                                                                                                       [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit sends invoice_paid_email once on settlement and skips duplicate or paid-after-expiry calls[39m[90m                                                                                                       [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit sends invoice_expired_email only for expired pending invoices and skips paused waiting_verification invoices[39m[90m                                                                                     [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit shows status-aware WhatsApp invoice action and branchClass title on admin ViewOrder page[39m[90m                                                                                                         [39m [90m0.19s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\LaunchChecklistPageTest[39m
  [32;1m✓[39;22m[90m [39m[90mit allows only pemilik to access the launch checklist page[39m[90m                                                                                                                                          [39m [90m0.31s[39m  
  [32;1m✓[39;22m[90m [39m[90mit flags missing launch requirements and hides secret values from rendered output[39m[90m                                                                                                                   [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90mit marks system ready when required items pass while warning on zero defaults and log mailer[39m[90m                                                                                                        [39m [90m0.15s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects invalid numeric and json values in required settings[39m[90m                                                                                                                                     [39m [90m0.11s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ManualTransferNotificationTest[39m
  [32;1m✓[39;22m[90m [39m[90mit sends manual_proof_underpaid_email after commit with proof amounts, note, and shifted WIB deadline[39m[90m                                                                                               [39m [90m1.73s[39m  
  [32;1m✓[39;22m[90m [39m[90mit sends manual_proof_rejected_email and skips sending when payment validation fails[39m[90m                                                                                                                [39m [90m0.60s[39m  
  [32;1m✓[39;22m[90m [39m[90mit keeps committed rejection and logs warning when email sending throws[39m[90m                                                                                                                             [39m [90m0.38s[39m  
  [32;1m✓[39;22m[90m [39m[90mit shows status-aware WhatsApp buttons on ViewManualTransferProof without misleading fallback[39m[90m                                                                                                       [39m [90m0.42s[39m  
  [32;1m✓[39;22m[90m [39m[90mit tracks manual proof notification templates in launch readiness report[39m[90m                                                                                                                            [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit queues invoice_paid_email only after approve succeeds and skips when payment does not match[39m[90m                                                                                                      [39m [90m0.52s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ManualTransferTest[39m
  [32;1m✓[39;22m[90m [39m[90mit stores manual transfer proof on local private disk, pauses deadline, and enforces proof access authorization[39m[90m                                                                                     [39m [90m0.26s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles approve action cleanly and activates order[39m[90m                                                                                                                                               [39m [90m0.36s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles underpaid -> remaining manual upload -> approved flow and keeps deadline shifted forward[39m[90m                                                                                                 [39m [90m0.59s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles reject proof action and restores invoice deadline[39m[90m                                                                                                                                        [39m [90m0.39s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects approve, underpaid, and reject actions when payment does not match invoice[39m[90m                                                                                                               [39m [90m0.64s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\MentorPortalTest[39m
  [32;1m✓[39;22m[90m [39m[90mit redirects guests to login, limits mentor work routes to mentors, and keeps mentor application open for web users[39m[90m                                                                                 [39m [90m6.94s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles mentor profile submission, private document storage, duplicate prevention, and reapply after rejection[39m[90m                                                                                   [39m [90m0.49s[39m  
  [32;1m✓[39;22m[90m [39m[90mit limits each approved mentor to one independent branch and validates regular class proposals[39m[90m                                                                                                      [39m [90m0.57s[39m  
  [32;1m✓[39;22m[90m [39m[90mit enforces paid-only private address visibility and runs full session execution with GPS radius and duration flagging[39m[90m                                                                              [39m [90m0.48s[39m  
  [32;1m✓[39;22m[90m [39m[90mit requires private no-show proof photo when student is absent and restricts photo access[39m[90m                                                                                                           [39m [90m0.36s[39m  
  [32;1m✓[39;22m[90m [39m[90mit issues QR reports only for assigned paid orders and displays mentor payouts accurately[39m[90m                                                                                                           [39m [90m0.30s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\NotificationTemplateAndConfigTest[39m
  [32;1m✓[39;22m[90m [39m[90mit uses Asia/Jakarta as default application timezone[39m[90m                                                                                                                                                [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders active notification templates with single and double brace placeholders[39m[90m                                                                                                                  [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit builds normalized WhatsApp URLs only for valid Indonesian numbers and active whatsapp templates[39m[90m                                                                                                  [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit sends plain-text template emails via Mailable and guards invalid recipients or wrong channels[39m[90m                                                                                                    [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders app header layout without starter kit links and respects user roles[39m[90m                                                                                                                      [39m [90m6.69s[39m  
  [32;1m✓[39;22m[90m [39m[90mit implements ShouldQueue on TemplateNotificationMail and stores a database queue job[39m[90m                                                                                                               [39m [90m0.15s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\NotificationTemplateSeederTest[39m
  [32;1m✓[39;22m[90m [39m[90mit seeds all 10 active notification templates idempotently and passes launch readiness checks[39m[90m                                                                                                       [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit preserves existing customized templates when re-run[39m[90m                                                                                                                                              [39m [90m0.11s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\PaymentShowTest[39m
  [32;1m✓[39;22m[90m [39m[90mit authorizes invoice view strictly for owner, redirects guests, and denies other students[39m[90m                                                                                                          [39m [90m0.16s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\PublicSiteTest[39m
  [32;1m✓[39;22m[90m [39m[90mit renders home page with active packages, published CMS items, and active announcements only[39m[90m                                                                                                       [39m [90m0.17s[39m  
  [32;1m✓[39;22m[90m [39m[90mit filters blog index by category and protects unpublished or future blog posts with 404[39m[90m                                                                                                            [39m [90m1.37s[39m  
  [32;1m✓[39;22m[90m [39m[90mit displays only approved branches and approved classes with accurate seat counts[39m[90m                                                                                                                   [39m [90m0.61s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders FAQ and static pages while blocking unpublished pages and sanitizing HTML[39m[90m                                                                                                                [39m [90m0.67s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\ReportQrTest[39m
  [32;1m✓[39;22m[90m [39m[90mit generates a secure token, verification url, and valid svg qr code[39m[90m                                                                                                                                [39m [90m0.19s[39m  
  [32;1m✓[39;22m[90m [39m[90mit shows public report verification without leaking private contact or address data[39m[90m                                                                                                                 [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit returns 404 for unknown report verification tokens[39m[90m                                                                                                                                               [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit authorizes qr svg downloads strictly for paid owners and assigned mentors[39m[90m                                                                                                                        [39m [90m0.19s[39m  
  [32;1m✓[39;22m[90m [39m[90mit blocks student from downloading report qr before invoice is paid[39m[90m                                                                                                                                 [39m [90m0.13s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\RoleDashboardAndNavigationTest[39m
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from dashboard to login[39m[90m                                                                                                                                                    [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit routes students strictly to student area and blocks Filament admin panel[39m[90m                                                                                                                         [39m [90m0.76s[39m  
  [32;1m✓[39;22m[90m [39m[90mit routes mentors to mentor portal and blocks Filament admin panel[39m[90m                                                                                                                                  [39m [90m0.21s[39m  
  [32;1m✓[39;22m[90m [39m[90mit routes affiliate-only users to affiliate portal and blocks Filament admin panel[39m[90m                                                                                                                  [39m [90m1.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit keeps admin roles strictly inside Filament and shows blocked notice cleanly[39m[90m                                                                                                                      [39m [90m3.89s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders dynamic page titles on blog and static pages without leaking to subsequent requests[39m[90m                                                                                                      [39m [90m0.20s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Settings\ProfileUpdateTest[39m
  [32;1m✓[39;22m[90m [39m[90mprofile page is displayed[39m[90m                                                                                                                                                                           [39m [90m1.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mprofile information can be updated[39m[90m                                                                                                                                                                  [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90memail is stored in lowercase so the user can still log in[39m[90m                                                                                                                                           [39m [90m0.19s[39m  
  [32;1m✓[39;22m[90m [39m[90memail must be unique regardless of case[39m[90m                                                                                                                                                             [39m [90m0.17s[39m  
  [32;1m✓[39;22m[90m [39m[90memail verification status is unchanged when email address is unchanged[39m[90m                                                                                                                              [39m [90m0.17s[39m  
  [32;1m✓[39;22m[90m [39m[90muser can delete their account[39m[90m                                                                                                                                                                       [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mcorrect password must be provided to delete account[39m[90m                                                                                                                                                 [39m [90m0.12s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\Settings\SecurityTest[39m
  [32;1m✓[39;22m[90m [39m[90msecurity settings page can be rendered[39m[90m                                                                                                                                                              [39m [90m2.69s[39m  
  [32;1m✓[39;22m[90m [39m[90msecurity settings page requires password confirmation when enabled[39m[90m                                                                                                                                  [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90msecurity settings page renders without two factor when feature is disabled[39m[90m                                                                                                                          [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mtwo factor authentication disabled when confirmation abandoned between requests[39m[90m                                                                                                                     [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mtwo factor setup does not reveal the secret when already enabled[39m[90m                                                                                                                                    [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mrecovery codes are only loaded when requested[39m[90m                                                                                                                                                       [39m [90m0.42s[39m  
  [32;1m✓[39;22m[90m [39m[90mpassword can be updated[39m[90m                                                                                                                                                                             [39m [90m0.19s[39m  
  [32;1m✓[39;22m[90m [39m[90mcorrect password must be provided to update password[39m[90m                                                                                                                                                [39m [90m0.16s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\StudentDashboardTest[39m
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.dashboard')[39m[90m                                                                                                               [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.sessions')[39m[90m                                                                                                                [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.tracking')[39m[90m                                                                                                                [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.invoices')[39m[90m                                                                                                                [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.materials')[39m[90m                                                                                                               [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.complaints')[39m[90m                                                                                                              [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90mit redirects guests away from all student dashboard routes with ('student.affiliate')[39m[90m                                                                                                               [39m [90m0.14s[39m  
  [32;1m✓[39;22m[90m [39m[90mit renders student dashboard summary for locked and unlocked payment states[39m[90m                                                                                                                         [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90mit lists only the authenticated student invoices including paused status[39m[90m                                                                                                                            [39m [90m0.56s[39m  
  [32;1m✓[39;22m[90m [39m[90mit keeps materials and reports locked before payment and unlocks matching content after payment[39m[90m                                                                                                     [39m [90m0.80s[39m  
  [32;1m✓[39;22m[90m [39m[90mit shows empty state when no paid private session is departing and renders latest tracking coordinates when active[39m[90m                                                                                  [39m [90m0.67s[39m  
  [32;1m✓[39;22m[90m [39m[90mit prefills affiliate code on booking page from ref query parameter[39m[90m                                                                                                                                 [39m [90m0.15s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\StudentOperationsTest[39m
  [32;1m✓[39;22m[90m [39m[90mit reschedules a paid active session and resets mentor response to pending[39m[90m                                                                                                                          [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit rejects rescheduling for unpaid orders, past dates, completed sessions, and other students[39m[90m                                                                                                       [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit cancels a session without internal refund and validates reason and ownership[39m[90m                                                                                                                     [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit creates a mentor change complaint and validates complaint ownership and session match[39m[90m                                                                                                            [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit handles affiliate application, duplicate bank account flagging, and rejected resubmission cleanly[39m[90m                                                                                                [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit supports session rescheduling, complaint submission, and affiliate ui through livewire pages[39m[90m                                                                                                     [39m [90m2.18s[39m  

  [30;42;1m PASS [39;49;22m[39m Tests\Feature\XenditPaymentTest[39m
  [32;1m✓[39;22m[90m [39m[90mit creates a Xendit invoice via Http::fake with Basic Auth and reuses pending invoice[39m[90m                                                                                                               [39m [90m0.23s[39m  
  [32;1m✓[39;22m[90m [39m[90mit processes Xendit webhook without CSRF token, rejects bad callback token, and settles idempotently with affiliate commission[39m[90m                                                                      [39m [90m0.16s[39m  
  [32;1m✓[39;22m[90m [39m[90mit does not reactivate an expired invoice when a late Xendit PAID webhook arrives[39m[90m                                                                                                                   [39m [90m0.12s[39m  
  [32;1m✓[39;22m[90m [39m[90mit ignores Xendit webhook when the matched payment method is not Xendit[39m[90m                                                                                                                             [39m [90m0.11s[39m  
  [32;1m✓[39;22m[90m [39m[90mit does not settle an invoice when Xendit PAID webhook omits payment amount[39m[90m                                                                                                                         [39m [90m0.13s[39m  
  [32;1m✓[39;22m[90m [39m[90mit does not settle an invoice when Xendit SETTLED webhook reports an underpaid amount[39m[90m                                                                                                               [39m [90m0.20s[39m  

  [90mTests:[39m    [32;1m168 passed[39;22m[90m (1655 assertions)[39m
  [90mDuration:[39m [39m104.75s[39m


composer_test_exit=0
  
## git status  
 M app/Actions/Fortify/CreateNewUser.php
 M app/Providers/Filament/AdminPanelProvider.php
 M app/Services/MentorOperationsService.php
 M bootstrap/app.php
 M composer.json
 M composer.lock
 M package-lock.json
 M package.json
 M phpunit.xml
 D public/favicon.svg
 M resources/css/app.css
 M resources/js/app.js
 M resources/js/booking-map.js
 M resources/views/components/app-logo-icon.blade.php
 M resources/views/components/app-logo.blade.php
 M resources/views/components/filament-brand-logo.blade.php
 M resources/views/components/mentor-nav.blade.php
 D resources/views/components/theme-toggle.blade.php
 M resources/views/dashboard.blade.php
 M resources/views/flux/icon/book-open-text.blade.php
 M resources/views/flux/icon/book-open.blade.php
 M resources/views/flux/icon/building-complex.blade.php
 M resources/views/flux/icon/calendar-clock.blade.php
 M resources/views/flux/icon/chevrons-up-down.blade.php
 M resources/views/flux/icon/file-text.blade.php
 M resources/views/flux/icon/folder-git-2.blade.php
 M resources/views/flux/icon/graduation-cap.blade.php
 M resources/views/flux/icon/layout-grid.blade.php
 M resources/views/flux/icon/locate-fixed.blade.php
 M resources/views/flux/icon/map-pin.blade.php
 M resources/views/flux/icon/message-circle.blade.php
 M resources/views/flux/icon/qr-code.blade.php
 M resources/views/flux/icon/shield-check.blade.php
 M resources/views/flux/icon/users.blade.php
 M resources/views/layouts/app/header.blade.php
 M resources/views/layouts/app/sidebar.blade.php
 M resources/views/layouts/auth/card.blade.php
 M resources/views/layouts/auth/simple.blade.php
 M resources/views/layouts/auth/split.blade.php
 M resources/views/layouts/public.blade.php
 M resources/views/pages/auth/login.blade.php
 M "resources/views/pages/mentor/\342\232\241branch.blade.php"
 M "resources/views/pages/mentor/\342\232\241profile.blade.php"
 M "resources/views/pages/payment/\342\232\241show.blade.php"
 M resources/views/pages/settings/layout.blade.php
 M "resources/views/pages/settings/\342\232\241appearance.blade.php"
 M "resources/views/pages/student/\342\232\241materials.blade.php"
 M "resources/views/pages/\342\232\241home.blade.php"
 M resources/views/partials/head.blade.php
 M routes/web.php
 M tests/Feature/DashboardTest.php
 M tests/Feature/MentorPortalTest.php
 M tests/Feature/RoleDashboardAndNavigationTest.php
?? app/Http/Middleware/
?? audit-ui.md
?? database/seeders/DemoSystemSeeder.php
?? hasil-akses-detail.md
?? hasil-akses-patch.md
?? hasil-akses-ui-patch.md
?? hasil-akses-ui.md
?? hasil-akses.md
?? hasil-cek-20261226-185608.md
?? hasil-cek-akhir.md
?? hasil-cek-sisa.md
?? hasil-demo-patch.md
?? hasil-disk.md
?? hasil-final.md
?? hasil-lanjutan-20261226-185949.md
?? hasil-mentor-nav-patch.md
?? hasil-rapih.md
?? hasil-verifikasi.md
?? hay.md
?? inspect-fix-all.md
?? inspect-jenjang-cabang.md
?? inspect-lanjutan.md
?? public/images/logo-aqila-mark.png
?? public/images/logo-aqila-white.png
?? resources/views/components/filament-admin-styles.blade.php
?? resources/views/components/filament-login-footer.blade.php
?? resources/views/components/filament-login-header.blade.php
?? seed-inspect.md
?? timpa.md
