<?php

namespace App\Modules\Core\Models;

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organisation extends Model
{
    use HasFactory;

    // Pas de BelongsToTenant — c'est le tenant lui-même.
    use SoftDeletes;

    protected $fillable = [
        'name', 'legal_status', 'ifu', 'rccm',
        'address', 'po_box', 'phone', 'email', 'logo',
        'currency_code', 'timezone', 'language',
        'fiscal_year_start', 'fiscal_year_mode',
        'numbering_strategy',
        'doc_prefix_purchase', 'doc_year_format', 'doc_counter_width',
        'max_line_discount_percent',
        'default_tax_id',
        'low_stock_threshold_mode', 'low_stock_threshold',
        'barcode_scanner_enabled', 'thermal_print_logo', 'import_export_enabled',
        'document_header', 'document_footer',
    ];

    protected $casts = [
        'fiscal_year_start' => 'date',
        'barcode_scanner_enabled' => 'boolean',
        'thermal_print_logo' => 'boolean',
        'import_export_enabled' => 'boolean',
        'document_header' => 'array',
        'document_footer' => 'array',
        'low_stock_threshold' => 'decimal:4',
        'doc_year_format' => 'integer',
        'doc_counter_width' => 'integer',
        'max_line_discount_percent' => 'decimal:2',
    ];

    /**
     * Factory explicite : les modèles vivent sous App\Modules, hors convention Laravel.
     */
    protected static function newFactory(): OrganisationFactory
    {
        return OrganisationFactory::new();
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    /**
     * Abonnement courant : le plus récent parmi les abonnements actifs.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->ofMany(
            ['starts_at' => 'max', 'id' => 'max'],
            fn ($query) => $query->where('status', 'active')
        );
    }

    /**
     * Historique complet des abonnements (actifs, expirés, remplacés).
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function fiscalYears(): HasMany
    {
        return $this->hasMany(FiscalYear::class);
    }

    public function currentFiscalYear(): HasOne
    {
        return $this->hasOne(FiscalYear::class)
            ->where('status', 'open')
            ->latestOfMany('starts_at');
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function taxTypes(): HasMany
    {
        return $this->hasMany(TaxType::class);
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(Tax::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function defaultTax(): BelongsTo
    {
        return $this->belongsTo(Tax::class, 'default_tax_id');
    }
}
