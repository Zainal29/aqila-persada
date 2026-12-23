<?php

use App\Mail\TemplateNotificationMail;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Services\NotificationTemplateService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('uses Asia/Jakarta as default application timezone', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});

it('renders active notification templates with single and double brace placeholders', function () {
    NotificationTemplate::query()->create([
        'code' => 'invoice_paid_wa',
        'channel' => 'whatsapp',
        'body' => 'Halo {nama}, tagihan {{ invoice_number }} sebesar {nominal} sudah lunas ({tidak_ada}).',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => 'inactive_tpl',
        'channel' => 'whatsapp',
        'body' => 'Tidak boleh tampil.',
        'is_active' => false,
    ]);

    $service = app(NotificationTemplateService::class);

    $rendered = $service->render('invoice_paid_wa', [
        'nama' => 'Siti',
        'invoice_number' => 'INV-2026-001',
        'nominal' => 'Rp 450.000',
    ]);

    expect($rendered)->not->toBeNull()
        ->and($rendered['channel'])->toBe('whatsapp')
        ->and($rendered['body'])->toBe('Halo Siti, tagihan INV-2026-001 sebesar Rp 450.000 sudah lunas ({tidak_ada}).')
        ->and($service->render('inactive_tpl'))->toBeNull()
        ->and($service->render('missing_tpl'))->toBeNull();
});

it('builds normalized WhatsApp URLs only for valid Indonesian numbers and active whatsapp templates', function () {
    NotificationTemplate::query()->create([
        'code' => 'reminder_wa',
        'channel' => 'whatsapp',
        'body' => 'Jadwal les {nama} jam 16:00 WIB.',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => 'reminder_email',
        'channel' => 'email',
        'subject' => 'Pengingat Jadwal',
        'body' => 'Isi email.',
        'is_active' => true,
    ]);

    $service = app(NotificationTemplateService::class);

    $urlFromLocal = $service->buildWhatsAppUrl('0812-3456-7890', 'reminder_wa', ['nama' => 'Budi']);
    $urlFromPlus = $service->buildWhatsAppUrl('+62 812 3456 7890', 'reminder_wa', ['nama' => 'Budi']);

    expect($urlFromLocal)->toBe('https://wa.me/6281234567890?text='.rawurlencode('Jadwal les Budi jam 16:00 WIB.'))
        ->and($urlFromPlus)->toBe($urlFromLocal)
        ->and($service->buildWhatsAppUrl('12345', 'reminder_wa', ['nama' => 'Budi']))->toBeNull()
        ->and($service->buildWhatsAppUrl('081234567890', 'reminder_email'))->toBeNull();
});

it('sends plain-text template emails via Mailable and guards invalid recipients or wrong channels', function () {
    Mail::fake();

    NotificationTemplate::query()->create([
        'code' => 'invoice_created_email',
        'channel' => 'email',
        'subject' => 'Tagihan {invoice_number} Dibuat',
        'body' => 'Halo {nama}, mohon selesaikan tagihan {invoice_number}.',
        'is_active' => true,
    ]);

    NotificationTemplate::query()->create([
        'code' => 'wa_only',
        'channel' => 'whatsapp',
        'body' => 'Pesan WA.',
        'is_active' => true,
    ]);

    $service = app(NotificationTemplateService::class);

    expect($service->sendEmail('invoice_created_email', 'budi@example.com', [
        'nama' => 'Budi',
        'invoice_number' => 'INV-99',
    ]))->toBeTrue();

    Mail::assertQueued(TemplateNotificationMail::class, function (TemplateNotificationMail $mail): bool {
        return $mail->hasTo('budi@example.com')
            && $mail->mailSubject === 'Tagihan INV-99 Dibuat'
            && $mail->bodyText === 'Halo Budi, mohon selesaikan tagihan INV-99.';
    });

    expect($service->sendEmail('wa_only', 'budi@example.com'))->toBeFalse()
        ->and($service->sendEmail('invoice_created_email', 'bukan-email'))->toBeFalse()
        ->and($service->sendEmail('tidak_ada', 'budi@example.com'))->toBeFalse();

    Mail::assertQueuedCount(1);
});

it('renders app header layout without starter kit links and respects user roles', function () {
    $student = User::factory()->create(['name' => 'Rani Siswa']);
    $student->assignRole('siswa');

    $this->actingAs($student);
    $studentHtml = Blade::render('<x-layouts::app.header><main>Konten</main></x-layouts::app.header>');

    expect($studentHtml)
        ->toContain('Area Siswa')
        ->not->toContain('Portal Mentor')
        ->not->toContain('Panel Admin')
        ->not->toContain('livewire-starter-kit')
        ->not->toContain('laravel.com/docs/starter-kits');

    $admin = User::factory()->create(['name' => 'Owner']);
    $admin->assignRole('pemilik');

    $this->actingAs($admin);
    $adminHtml = Blade::render('<x-layouts::app.header><main>Konten</main></x-layouts::app.header>');

    expect($adminHtml)->toContain('Panel Admin');
});

it('implements ShouldQueue on TemplateNotificationMail and stores a database queue job', function () {
    expect(new TemplateNotificationMail('Subjek', 'Isi'))->toBeInstanceOf(ShouldQueue::class);

    config()->set('queue.default', 'database');

    NotificationTemplate::query()->create([
        'code' => 'queue_check_email',
        'channel' => 'email',
        'subject' => 'Cek Antrean',
        'body' => 'Isi pesan antrean.',
        'is_active' => true,
    ]);

    $queued = app(NotificationTemplateService::class)->sendEmail('queue_check_email', 'antrean@example.com');

    expect($queued)->toBeTrue()
        ->and(DB::table('jobs')->count())->toBe(1);
});
