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
}
