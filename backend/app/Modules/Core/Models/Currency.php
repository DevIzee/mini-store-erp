<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Services\Money;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    // Catalogue global — pas de BelongsToTenant. Clé primaire = le code ISO (ex. 'XOF').
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code', 'name', 'symbol', 'decimals', 'is_active',
    ];

    protected $casts = [
        'decimals' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Service d'arrondi réglé sur les décimales de cette devise.
     */
    public function money(): Money
    {
        return new Money($this->decimals);
    }
}
