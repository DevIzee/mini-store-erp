<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentSequence extends Model
{
    // ⚠️  Ce modèle ne doit JAMAIS être utilisé directement dans un controller.
    //     Accès exclusif via DocumentNumberingService::next() avec lockForUpdate().
    //     Pas de BelongsToTenant — la séquence est une ressource système critique.

    public $timestamps = false;

    protected $fillable = [
        'organisation_id', 'document_type', 'scope_id', 'year',
        'prefix', 'year_format', 'counter_width', 'last_value',
    ];

    protected $casts = [
        'scope_id' => 'integer',
        'year' => 'integer',
        'year_format' => 'integer',
        'counter_width' => 'integer',
        'last_value' => 'integer',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }
}
