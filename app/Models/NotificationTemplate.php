<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $channel
 * @property string|null $subject
 * @property string $body
 * @property bool $is_active
 */
class NotificationTemplate extends Model
{
    protected $fillable = [
        'code',
        'channel',
        'subject',
        'body',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
