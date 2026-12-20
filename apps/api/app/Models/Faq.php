<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table `faqs`. Généré depuis docs/database/schema.dbml. */
class Faq extends Model
{
    use HasFactory, BelongsToCabinet;

    public $timestamps = false;

    protected $fillable = [
        'cabinet_id',
        'question_fr',
        'answer_fr',
        'question_ar',
        'answer_ar',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }
}
