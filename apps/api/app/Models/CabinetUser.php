<?php

namespace App\Models;

use App\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `cabinet_user`. Généré depuis docs/database/schema.dbml. */
class CabinetUser extends Model
{
    use HasFactory;

    protected $table = 'cabinet_user';

    protected $fillable = [
        'cabinet_id',
        'user_id',
        'job_title',
        'is_owner',
        'status',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
            'status' => MemberStatus::class,
            'joined_at' => 'datetime',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
