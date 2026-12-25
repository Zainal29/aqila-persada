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
     * Hitung distance_km (desimal 2 angka), billable_km (kelebihan di atas radius gratis, bulat ke atas),
     * dan distance_fee berdasarkan faktor koreksi, tarif per km, dan radius gratis dari tabel settings.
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
        $defaultsToLoad = [];

        if ($correctionFactor === null) {
            $defaultsToLoad['distance_correction_factor'] = self::DEFAULT_CORRECTION_FACTOR;
        }

        if ($ratePerKm === null) {
            $defaultsToLoad['distance_rate_per_km'] = self::DEFAULT_RATE_PER_KM;
        }

        if ($freeRadiusKm === null) {
            $defaultsToLoad['distance_free_radius_km'] = self::DEFAULT_FREE_RADIUS_KM;
        }

        $settings = $defaultsToLoad === [] ? [] : $this->loadNumericSettings($defaultsToLoad);

        $factor = max(0.0, $correctionFactor ?? $settings['distance_correction_factor']);
        $rate = max(0.0, $ratePerKm ?? $settings['distance_rate_per_km']);
        $freeRadius = max(0.0, $freeRadiusKm ?? $settings['distance_free_radius_km']);

        $straightLineKm = $this->haversineKm($fromLat, $fromLng, $toLat, $toLng);
        $distanceKm = round($straightLineKm * $factor, 2);
        $billableKm = $this->calculateBillableKm($distanceKm, $freeRadius);
        $distanceFee = $rate <= 0.0 ? 0.0 : round($billableKm * $rate, 2);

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
        $defaultsToLoad = [];

        if ($ratePerKm === null) {
            $defaultsToLoad['distance_rate_per_km'] = self::DEFAULT_RATE_PER_KM;
        }

        if ($freeRadiusKm === null) {
            $defaultsToLoad['distance_free_radius_km'] = self::DEFAULT_FREE_RADIUS_KM;
        }

        $settings = $defaultsToLoad === [] ? [] : $this->loadNumericSettings($defaultsToLoad);

        $rate = max(0.0, $ratePerKm ?? $settings['distance_rate_per_km']);
        $freeRadius = max(0.0, $freeRadiusKm ?? $settings['distance_free_radius_km']);

        if ($rate <= 0.0) {
            return 0.0;
        }

        $billableKm = $this->calculateBillableKm($distanceKm, $freeRadius);

        return round($billableKm * $rate, 2);
    }

    private function calculateBillableKm(float $distanceKm, float $freeRadiusKm): int
    {
        $excessKm = round($distanceKm - $freeRadiusKm, 2);

        if ($excessKm <= 0.0) {
            return 0;
        }

        return (int) ceil($excessKm);
    }

    /**
     * @param  array<string, float>  $defaults
     * @return array<string, float>
     */
    private function loadNumericSettings(array $defaults): array
    {
        $values = Setting::query()
            ->whereIn('key', array_keys($defaults))
            ->pluck('value', 'key');

        $resolved = [];

        foreach ($defaults as $key => $default) {
            $raw = $values->get($key);
            $resolved[$key] = ($raw === null || $raw === '' || ! is_numeric($raw))
                ? $default
                : (float) $raw;
        }

        return $resolved;
    }
}
