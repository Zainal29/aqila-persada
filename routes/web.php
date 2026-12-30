<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\MaterialFileController;
use App\Http\Controllers\MentorDocumentController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\PayoutProofController;
use App\Http\Controllers\ReportVerificationController;
use App\Http\Controllers\SessionNoShowPhotoController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use App\Http\Middleware\VerifyXenditWebhookToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/blog', 'pages::blog.index')->name('blog.index');
Route::livewire('/blog/{slug}', 'pages::blog.show')->name('blog.show');
Route::livewire('/cabang', 'pages::branches.index')->name('branches.index');
Route::livewire('/faq', 'pages::faq.index')->name('faq.index');
Route::livewire('/halaman/{slug}', 'pages::page.show')->name('page.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::livewire('/pesan', 'pages::booking.create')->name('booking.create');

Route::get('/rapor/verifikasi/{token}', [ReportVerificationController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->name('reports.verify');

Route::livewire('/tagihan/{invoice}', 'pages::payment.show')
    ->middleware('auth')
    ->name('payment.show');

Route::get('/tagihan/bukti/{proof}', [PaymentProofController::class, 'show'])
    ->middleware('auth')
    ->name('payment.proof.show');
Route::get('/mentor/{mentorProfile}/dokumen/{type}', [MentorDocumentController::class, 'show'])
    ->middleware('auth')
    ->whereIn('type', ['cv', 'certificate'])
    ->name('mentor.documents.show');

Route::get('/sesi/{classSession}/bukti-tidak-hadir', [SessionNoShowPhotoController::class, 'show'])
    ->middleware('auth')
    ->name('sessions.no-show-photo.show');

Route::get('/pencairan/afiliator/{commission}/bukti', [PayoutProofController::class, 'showAffiliateProof'])
    ->middleware('auth')
    ->name('payouts.affiliate.proof.show');

Route::get('/pencairan/mentor/{payout}/bukti', [PayoutProofController::class, 'showMentorProof'])
    ->middleware('auth')
    ->name('payouts.mentor.proof.show');

Route::get('/afiliator', fn () => redirect()->route('student.affiliate'))
    ->middleware(['auth', 'portal.web', 'portal.student'])
    ->name('affiliate.portal');

Route::post('/webhooks/xendit', XenditWebhookController::class)
    ->middleware([VerifyXenditWebhookToken::class, 'throttle:60,1'])
    ->name('webhooks.xendit');

Route::middleware(['auth', 'portal.web', 'portal.student'])->prefix('siswa')->group(function () {
    Route::livewire('/', 'pages::student.index')->name('student.dashboard');
    Route::livewire('/jadwal', 'pages::student.sessions')->name('student.sessions');
    Route::livewire('/lacak', 'pages::student.tracking')->name('student.tracking');
    Route::livewire('/tagihan', 'pages::student.invoices')->name('student.invoices');
    Route::livewire('/materi', 'pages::student.materials')->name('student.materials');
    Route::livewire('/keluhan', 'pages::student.complaints')->name('student.complaints');
    Route::livewire('/afiliator', 'pages::student.affiliate')->name('student.affiliate');

    Route::get('/materi/{material}/unduh', [MaterialFileController::class, 'download'])
        ->name('student.materials.download');
    Route::get('/rapor/{report}/qr', [ReportVerificationController::class, 'downloadQr'])
        ->withoutMiddleware('portal.student')
        ->name('student.reports.qr');
});

Route::middleware(['auth', 'portal.web'])->prefix('mentor')->group(function () {
    Route::livewire('/profil', 'pages::mentor.profile')->name('mentor.profile');

    Route::middleware('portal.mentor')->group(function () {
        Route::livewire('/', 'pages::mentor.index')->name('mentor.dashboard');
        Route::livewire('/jadwal', 'pages::mentor.sessions')->name('mentor.sessions');
        Route::livewire('/cabang', 'pages::mentor.branch')->name('mentor.branch');
        Route::livewire('/rapor', 'pages::mentor.reports')->name('mentor.reports');
        Route::livewire('/pencairan', 'pages::mentor.payouts')->name('mentor.payouts');
    });
});

Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->get('dashboard', function (Request $request) {
    $user = $request->user();

    if (! $user instanceof User) {
        return redirect()->route('login');
    }

    if ($user->isBlocked()) {
        return view('dashboard');
    }

    if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
        return redirect()->to('/admin');
    }

    if ($user->hasRole('mentor') || $user->mentorProfile()->exists()) {
        return redirect()->route('mentor.dashboard');
    }

    if ($user->hasRole('afiliator') && ! $user->hasRole('siswa') && ! $user->studentOrders()->exists()) {
        return redirect()->route('student.affiliate');
    }

    return redirect()->route('student.dashboard');
})->name('dashboard');

require __DIR__.'/settings.php';
