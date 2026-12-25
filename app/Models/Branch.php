<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $mentor_id
 * @property string $name
 * @property bool $is_central
 * @property string $address
 * @property string $lat
 * @property string $lng
 * @property string|null $google_maps_url
 * @property int $capacity
 * @property string|null $schedule_note
 * @property array<int, string>|null $photos
 * @property string $status
 * @property string|null $rejection_reason
 * @property CarbonInterface|null $agreement_accepted_at
 * @property CarbonInterface|null $purple_verified_at
 * @property int|null $verified_by
 */
class Branch extends Model
{
    protected $fillable = [
        'mentor_id',
        'name',
        'is_central',
        'address',
        'lat',
        'lng',
        'google_maps_url',
        'capacity',
        'schedule_note',
        'photos',
        'status',
        'rejection_reason',
        'agreement_accepted_at',
        'purple_verified_at',
        'verified_by',
    ];

    protected function casts(): array
    {
        return [
            'is_central' => 'boolean',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'photos' => 'array',
            'agreement_accepted_at' => 'datetime',
            'purple_verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return HasMany<BranchClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(BranchClass::class);
    }

    public function coordinatesString(): ?string
    {
        if (! is_numeric($this->lat) || ! is_numeric($this->lng)) {
            return null;
        }

        return number_format((float) $this->lat, 7, '.', '').','.number_format((float) $this->lng, 7, '.', '');
    }

    public function googleMapsUrl(): ?string
    {
        $customUrl = $this->getAttribute('google_maps_url');

        if (is_string($customUrl) && filled($customUrl)) {
            $trimmed = trim($customUrl);
            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

            if (in_array($scheme, ['http', 'https'], true)) {
                return $trimmed;
            }
        }

        $coords = $this->coordinatesString();

        if ($coords === null) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($coords);
    }

    public function googleMapsDirectionsUrl(string $travelMode = 'two-wheeler'): ?string
    {
        $coords = $this->coordinatesString();

        if ($coords === null) {
            return null;
        }

        $allowedModes = ['driving', 'walking', 'bicycling', 'two-wheeler', 'transit'];
        $mode = in_array($travelMode, $allowedModes, true) ? $travelMode : 'two-wheeler';

        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($coords).'&travelmode='.rawurlencode($mode);
    }
}
