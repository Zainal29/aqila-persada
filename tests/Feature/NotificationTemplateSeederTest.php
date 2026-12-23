<?php

use App\Models\NotificationTemplate;
use App\Services\LaunchReadinessService;
use App\Services\NotificationTemplateService;
use Database\Seeders\BimbelFoundationSeeder;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('seeds all 10 active notification templates idempotently and passes launch readiness checks', function () {
    $this->seed(NotificationTemplateSeeder::class);
    $this->seed(NotificationTemplateSeeder::class);

    $expectedCodes = [
        NotificationTemplateService::INVOICE_CREATED_EMAIL => 'email',
        NotificationTemplateService::INVOICE_CREATED_WA => 'whatsapp',
        NotificationTemplateService::INVOICE_PAID_EMAIL => 'email',
        NotificationTemplateService::INVOICE_PAID_WA => 'whatsapp',
        NotificationTemplateService::INVOICE_EXPIRED_EMAIL => 'email',
        NotificationTemplateService::INVOICE_EXPIRED_WA => 'whatsapp',
        NotificationTemplateService::MANUAL_PROOF_UNDERPAID_EMAIL => 'email',
        NotificationTemplateService::MANUAL_PROOF_UNDERPAID_WA => 'whatsapp',
        NotificationTemplateService::MANUAL_PROOF_REJECTED_EMAIL => 'email',
        NotificationTemplateService::MANUAL_PROOF_REJECTED_WA => 'whatsapp',
    ];

    expect(NotificationTemplate::query()->count())->toBe(10);

    $report = app(LaunchReadinessService::class)->evaluate();
    $notifications = collect($report['sections']['notifications'])->keyBy('key');
    $service = app(NotificationTemplateService::class);

    $variables = [
        'nama' => 'Siti Aminah',
        'invoice_number' => 'INV-2026-001',
        'order_code' => 'ORD-2026-001',
        'package_name' => 'Paket Privat SMP',
        'nominal' => 'Rp 300.000,00',
        'deadline' => '24 Des 2026, 15:00 WIB',
        'payment_url' => 'https://example.test/tagihan/1',
        'claimed_amount' => 'Rp 200.000,00',
        'verified_amount' => 'Rp 150.000,00',
        'remaining_amount' => 'Rp 150.000,00',
        'admin_note' => 'Nominal kurang sesuai mutasi.',
    ];

    foreach ($expectedCodes as $code => $channel) {
        $template = NotificationTemplate::query()->where('code', $code)->firstOrFail();

        expect($template->channel)->toBe($channel)
            ->and($template->is_active)->toBeTrue()
            ->and($notifications->get("tpl_{$code}")['status'])->toBe(LaunchReadinessService::STATUS_PASSED);

        if ($channel === 'email') {
            expect($template->subject)->not->toBeNull()->not->toBe('');
        } else {
            expect($template->subject)->toBeNull();
        }

        $rendered = $service->render($code, $variables, $channel);

        expect($rendered)->not->toBeNull()
            ->and($rendered['body'])->not->toMatch('/\{[a-zA-Z0-9_.-]+\}/');

        if ($rendered['subject'] !== null) {
            expect($rendered['subject'])->not->toMatch('/\{[a-zA-Z0-9_.-]+\}/');
        }
    }
});

it('preserves existing customized templates when re-run', function () {
    NotificationTemplate::query()->create([
        'code' => NotificationTemplateService::INVOICE_CREATED_WA,
        'channel' => 'whatsapp',
        'subject' => null,
        'body' => 'Pesan kustom admin {invoice_number}.',
        'is_active' => false,
    ]);

    $this->seed(NotificationTemplateSeeder::class);

    $existing = NotificationTemplate::query()
        ->where('code', NotificationTemplateService::INVOICE_CREATED_WA)
        ->firstOrFail();

    expect(NotificationTemplate::query()->count())->toBe(10)
        ->and($existing->body)->toBe('Pesan kustom admin {invoice_number}.')
        ->and($existing->is_active)->toBeFalse();
});
