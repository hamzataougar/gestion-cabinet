<?php

namespace App\Models;

use App\Enums\DocTemplateType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table `document_templates`. Généré depuis docs/database/schema.dbml. */
class DocumentTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'cabinet_id',
        'type',
        'name',
        'locale',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'type' => DocTemplateType::class,
        ];
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function generatedDocuments(): HasMany
    {
        return $this->hasMany(GeneratedDocument::class, 'document_template_id');
    }
}
