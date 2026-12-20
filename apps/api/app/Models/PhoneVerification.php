<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Table `phone_verifications`. Généré depuis docs/database/schema.dbml. */
class PhoneVerification extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'phone',
        'code_hash',
        'attempts',
        'expires_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
