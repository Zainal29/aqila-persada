<?php

use App\Filament\Pages\LaunchChecklist;
use App\Models\Branch;
use App\Models\NotificationTemplate;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\LaunchReadinessService;
use App\Services\NotificationTemplateService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('allows only pemilik to access the launch checklist page', function () {
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    $staff = User::factory()->create();
    $staff->assignRole('staf_jaga');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $this->actingAs($owner)
        ->get(LaunchChecklist::getUrl())
        ->assertOk()
        ->assertSee('Cek Sebelum Buka');

    $this->actingAs($staff)
        ->get(LaunchChecklist::getUrl())
        ->assertForbidden();

    $this->actingAs($student)
        ->get(LaunchChecklist::getUrl())
        ->assertForbidden();
});

it('flags missing launch requirements and hides secret values from rendered output', function () {
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    config()->set('services.xendit.secret_key', 'xnd_test_secret_never_show_123');
    config()->set('services.xendit.callback_token', 'cb_tok_never_show_456');
    config()->set('services.xendit.base_url', 'https://api.xendit.co');

    $report = app(LaunchReadinessService::class)->evaluate();

    expect($report['is_ready'])->toBeFalse()
        ->and($report['failed_count'])->toBeGreaterThanOrEqual(3);

    Livewire::actingAs($owner)
        ->test(LaunchChecklist::class)
        ->assertOk()
        ->assertSee('Belum Siap')
        ->assertSee('Rekening Bank Pusat')
        ->assertSee('Cabang Pusat Aktif')
        ->assertSee('Paket Belajar Aktif')
        ->assertDontSee('xnd_test_secret_never_show_123')
        ->assertDontSee('cb_tok_never_show_456');
});

it('marks system ready when required items pass while warning on zero defaults and log mailer', function () {
    $owner = User::factory()->create();
    $owner->assignRole('pemilik');

    Setting::query()
        ->where('key', 'central_bank_account')
        ->update(['value' => 'BCA 1234567890 a.n. Aqila Persada']);

    Branch::query()->create([
        'name' => 'Cabang Pusat Semarang',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.9932000',
        'lng' => '110.4203000',
        'capacity' => 20,
        'status' => 'approved',
    ]);

    Package::query()->create([
        'name' => 'Reguler Matematika SD',
        'slug' => 'reguler-matematika-sd',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 4,
        'duration_minutes' => 90,
        'quota_per_class' => 5,
        'price' => '250000.00',
        'is_active' => true,
    ]);

    config()->set('services.xendit.secret_key', 'xnd_live_masked_key');
    config()->set('services.xendit.callback_token', 'cb_live_masked_token');
    config()->set('services.xendit.base_url', 'https://api.xendit.co');
    config()->set('app.timezone', 'Asia/Jakarta');
    config()->set('mail.default', 'log');
    config()->set('mail.from.address', 'hello@example.com');

    foreach ([
        [NotificationTemplateService::INVOICE_CREATED_EMAIL, 'email', 'Tagihan {invoice_number}'],
        [NotificationTemplateService::INVOICE_CREATED_WA, 'whatsapp', null],
        [NotificationTemplateService::INVOICE_PAID_EMAIL, 'email', 'Lunas {invoice_number}'],
        [NotificationTemplateService::INVOICE_PAID_WA, 'whatsapp', null],
        [NotificationTemplateService::INVOICE_EXPIRED_EMAIL, 'email', 'Kedaluwarsa {invoice_number}'],
        [NotificationTemplateService::INVOICE_EXPIRED_WA, 'whatsapp', null],
    ] as [$code, $channel, $subject]) {
        NotificationTemplate::query()->create([
            'code' => $code,
            'channel' => $channel,
            'subject' => $subject,
            'body' => 'Pesan untuk {invoice_number}',
            'is_active' => true,
        ]);
    }

    $report = app(LaunchReadinessService::class)->evaluate();

    expect($report['is_ready'])->toBeTrue()
        ->and($report['failed_count'])->toBe(0)
        ->and($report['warning_count'])->toBeGreaterThanOrEqual(2);

    Livewire::actingAs($owner)
        ->test(LaunchChecklist::class)
        ->assertOk()
        ->assertSee('Siap Dibuka')
        ->assertDontSee('xnd_live_masked_key')
        ->assertDontSee('cb_live_masked_token');
});

it('rejects invalid numeric and json values in required settings', function () {
    Setting::query()
        ->where('key', 'payment_deadline_hours')
        ->update(['value' => '0']);

    Setting::query()->create([
        'key' => 'custom_json_rule',
        'group' => 'payment',
        'value' => '{invalid-json',
        'value_type' => 'json',
        'is_required_before_launch' => true,
    ]);

    $report = app(LaunchReadinessService::class)->evaluate();
    $settingsByKey = collect($report['sections']['settings'])->keyBy('key');

    expect($report['is_ready'])->toBeFalse()
        ->and($settingsByKey->get('setting_payment_deadline_hours')['status'])->toBe(LaunchReadinessService::STATUS_FAILED)
        ->and($settingsByKey->get('setting_custom_json_rule')['status'])->toBe(LaunchReadinessService::STATUS_FAILED);
});
