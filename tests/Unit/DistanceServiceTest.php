<?php

use App\Models\Setting;
use App\Services\DistanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('returns zero distance and fee for identical coordinates', function () {
    $service = new DistanceService;

    $result = $service->calculate(-6.2000000, 106.8166667, -6.2000000, 106.8166667);

    expect($result['distance_km'])->toBe(0.0)
        ->and($result['billable_km'])->toBe(0)
        ->and($result['distance_fee'])->toBe(0.0);
});

it('applies default 1.3 correction factor when settings are absent', function () {
    $service = new DistanceService;

    $straightLine = $service->haversineKm(-6.2000000, 106.8166667, -6.2450000, 106.8166667);
    $expectedDistance = round($straightLine * 1.3, 2);

    $result = $service->calculate(-6.2000000, 106.8166667, -6.2450000, 106.8166667);

    expect($straightLine)->toBeGreaterThan(4.9)
        ->and($straightLine)->toBeLessThan(5.1)
        ->and($result['distance_km'])->toBe($expectedDistance)
        ->and($result['billable_km'])->toBe((int) ceil($expectedDistance))
        ->and($result['distance_fee'])->toBe(0.0);
});

it('reads correction factor, rate per km, and free radius from settings table', function () {
    Setting::query()->insert([
        ['key' => 'distance_correction_factor', 'group' => 'distance', 'value' => '1.4', 'value_type' => 'float', 'is_required_before_launch' => true],
        ['key' => 'distance_rate_per_km', 'group' => 'distance', 'value' => '3000', 'value_type' => 'float', 'is_required_before_launch' => true],
        ['key' => 'distance_free_radius_km', 'group' => 'distance', 'value' => '2', 'value_type' => 'float', 'is_required_before_launch' => true],
    ]);

    $service = new DistanceService;

    // 0.045 deg latitude ~ 5.00 km straight line -> * 1.4 = 7.01 km -> billable 8 km
    $result = $service->calculate(-6.2000000, 106.8166667, -6.2450000, 106.8166667);
    $expectedExcess = round($result['distance_km'] - 2.0, 2);
    $expectedFee = round((int) ceil($expectedExcess) * 3000.0, 2);

    expect($result['distance_km'])->toBe(round($service->haversineKm(-6.2000000, 106.8166667, -6.2450000, 106.8166667) * 1.4, 2))
        ->and($result['billable_km'])->toBe((int) ceil($result['distance_km']))
        ->and($result['distance_fee'])->toBe($expectedFee);
});

it('charges zero fee when corrected distance is within free radius', function () {
    Setting::query()->insert([
        ['key' => 'distance_correction_factor', 'group' => 'distance', 'value' => '1.3', 'value_type' => 'float', 'is_required_before_launch' => true],
        ['key' => 'distance_rate_per_km', 'group' => 'distance', 'value' => '5000', 'value_type' => 'float', 'is_required_before_launch' => true],
        ['key' => 'distance_free_radius_km', 'group' => 'distance', 'value' => '5', 'value_type' => 'float', 'is_required_before_launch' => true],
    ]);

    $service = new DistanceService;

    // ~2.22 km straight line -> ~2.89 km corrected (<= 5 km free radius)
    $result = $service->calculate(-6.2000000, 106.8166667, -6.2200000, 106.8166667);

    expect($result['distance_km'])->toBeLessThanOrEqual(5.0)
        ->and($result['billable_km'])->toBe((int) ceil($result['distance_km']))
        ->and($result['distance_fee'])->toBe(0.0);
});

it('rounds billable_km up and avoids floating-point drift on exact free radius boundaries', function () {
    $service = new DistanceService;

    expect($service->calculateFee(5.0, 2500.0, 5.0))->toBe(0.0)
        ->and($service->calculateFee(5.3, 2500.0, 2.3))->toBe(7500.0)
        ->and($service->calculateFee(5.31, 2500.0, 2.3))->toBe(10000.0);
});
