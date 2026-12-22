<?php

namespace App\Services;

use App\Models\Setting;

class DistanceService
{
    public const EARTH_RADIUS_KM = 6371.0;

    public const DEFAULT_CORRECTION_FACTOR = 1.3;

    public const DEFAULT_RATE_PER_KM = 0.0;

    public const DEFAULT_FREE_RADIUS_KM = 0.0;

    /**
     * Hitung jarak garis lurus (Haversine) dalam kilometer.
     */
    public function haversineKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);

        $fromLatRad = deg2rad($fromLat);
        $toLatRad = deg2rad($toLat);

        $haversine = sin($latDelta / 2) ** 2
            + cos($fromLatRad) * cos($toLatRad) * (sin($lngDelta / 2) ** 2);

        $clamped = min(1.0, max(0.0, $haversine));
        $centralAngle = 2 * atan2(sqrt($clamped), sqrt(1 - $clamped));

        return self::EARTH_RADIUS_KM * $centralAngle;
    }

    /**
     * Hitung distance_km (desimal 2 angka), billable_km (bulat ke atas), dan distance_fee
     * berdasarkan faktor koreksi, tarif per km, dan radius gratis dari tabel settings.
     *
     * @return array{
     *     distance_km: float,
     *     billable_km: int,
     *     distance_fee: float,
     * }
     */
    public function calculate(
        float $fromLat,
        float $fromLng,
        float $toLat,
        float $toLng,
        ?float $correctionFactor = null,
        ?float $ratePerKm = null,
        ?float $freeRadiusKm = null,
    ): array {
        $factor = max(0.0, $correctionFactor ?? $this->getNumericSetting('distance_correction_factor', self::DEFAULT_CORRECTION_FACTOR));
        $rate = max(0.0, $ratePerKm ?? $this->getNumericSetting('distance_rate_per_km', self::DEFAULT_RATE_PER_KM));
        $freeRadius = max(0.0, $freeRadiusKm ?? $this->getNumericSetting('distance_free_radius_km', self::DEFAULT_FREE_RADIUS_KM));

        $straightLineKm = $this->haversineKm($fromLat, $fromLng, $toLat, $toLng);
        $distanceKm = round($straightLineKm * $factor, 2);
        $billableKm = $distanceKm <= 0.0 ? 0 : (int) ceil($distanceKm);
        $distanceFee = $this->calculateFee($distanceKm, $rate, $freeRadius);

        return [
            'distance_km' => $distanceKm,
            'billable_km' => $billableKm,
            'distance_fee' => $distanceFee,
        ];
    }

    /**
     * Hitung ongkos jarak berdasarkan distance_km, tarif per km, dan radius gratis.
     */
    public function calculateFee(
        float $distanceKm,
        ?float $ratePerKm = null,
        ?float $freeRadiusKm = null,
    ): float {
        $rate = max(0.0, $ratePerKm ?? $this->getNumericSetting('distance_rate_per_km', self::DEFAULT_RATE_PER_KM));
        $freeRadius = max(0.0, $freeRadiusKm ?? $this->getNumericSetting('distance_free_radius_km', self::DEFAULT_FREE_RADIUS_KM));

        $excessKm = round($distanceKm - $freeRadius, 2);

        if ($excessKm <= 0.0 || $rate <= 0.0) {
            return 0.0;
        }

        $chargeableKm = (int) ceil($excessKm);

        return round($chargeableKm * $rate, 2);
    }

    private function getNumericSetting(string $key, float $default): float
    {
        $raw = Setting::query()->where('key', $key)->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return $default;
        }

        return (float) $raw;
    }
}
