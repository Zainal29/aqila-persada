<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'value',
        'value_type',
        'is_required_before_launch',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_required_before_launch' => 'boolean',
        ];
    }

    /**
     * Ambil banyak nilai pengaturan sekaligus dalam satu query.
     *
     * @param  list<string>  $keys
     * @return array<string, ?string>
     */
    public static function valuesFor(array $keys): array
    {
        return static::query()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->map(fn (mixed $value): ?string => is_scalar($value) && filled(trim((string) $value)) ? trim((string) $value) : null)
            ->all();
    }

    /**
     * Rapikan nomor WhatsApp Indonesia ke format 628xxxxxxxxx.
     */
    public static function normalizeWhatsappDigits(?string $raw): ?string
    {
        if (! filled($raw)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match('/^628\d{7,13}$/', $digits) === 1 ? $digits : null;
    }
}
