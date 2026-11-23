<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Organisation;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Numérotation des documents (ADR-006) : numéro sans trou ni doublon, format figé par série.
 *
 * Format stocké : `{PRÉFIXE}-{AA|AAAA}-{MM}-{COMPTEUR}` (ex. `M-26-11-000001`) ;
 * l'affichage retire les tirets (`display()`).
 * Série = (organisation, type, portée, année civile). Portée = id de l'entrepôt (vente, proforma,
 * bon de livraison) ou 0 (bon de commande, par organisation).
 */
class DocumentNumberingService
{
    /** Colonne de préfixe de l'entrepôt pour chaque type de document à portée entrepôt. */
    private const WAREHOUSE_PREFIX_COLUMNS = [
        'sale' => 'prefix_sale',
        'proforma' => 'prefix_proforma',
        'delivery_note' => 'prefix_delivery',
    ];

    /** Type de document dont la série est par organisation. */
    private const ORGANISATION_TYPE = 'purchase_order';

    /**
     * Donne le prochain numéro d'une série, de façon atomique.
     *
     * À appeler DANS la transaction de création du document, en dernière étape lente : le verrou
     * pris ici tient jusqu'à la fin de cette transaction, et un échec annule le numéro (aucun trou).
     * Appelé hors transaction, le service ouvre la sienne.
     *
     * @param  int  $organisationId  Organisation du document.
     * @param  string  $type  'sale' | 'proforma' | 'delivery_note' | 'purchase_order'.
     * @param  int  $scopeId  Id de l'entrepôt (vente, proforma, bon de livraison) ; 0 pour 'purchase_order'.
     * @param  DateTimeInterface|null  $at  Instant du document (maintenant par défaut) ; l'année et le mois
     *                                      du numéro sont ceux de cet instant dans le fuseau de l'organisation.
     * @return string Numéro avec tirets, ex. "FAC-2026-11-000042". Si le compteur dépasse sa largeur,
     *                le numéro s'allonge : refuser une vente serait pire.
     *
     * @throws InvalidArgumentException Type inconnu, portée incohérente, ou entrepôt inconnu de l'organisation.
     * @throws DomainException Préfixe déjà utilisé par une autre portée de l'organisation.
     */
    public function next(int $organisationId, string $type, int $scopeId, ?DateTimeInterface $at = null): string
    {
        $this->assertScope($type, $scopeId);

        $organisation = Organisation::findOrFail($organisationId);
        $local = ($at ? CarbonImmutable::instance($at) : CarbonImmutable::now())
            ->setTimezone($organisation->timezone);

        return DB::transaction(function () use ($organisation, $type, $scopeId, $local) {
            $this->ensureSeries($organisation, $type, $scopeId, $local->year);

            // Verrou de ligne : les autres documents de la même série attendent la fin de cette transaction.
            $series = DB::table('document_sequences')
                ->where($this->seriesKey($organisation->id, $type, $scopeId, $local->year))
                ->lockForUpdate()
                ->first();

            $value = (int) $series->last_value + 1;

            DB::table('document_sequences')->where('id', $series->id)->update(['last_value' => $value]);

            return $this->format($series, $local, $value);
        });
    }

    /**
     * Indique si un préfixe est libre pour une portée : il ne doit être utilisé, pour le même type de
     * document, par aucune AUTRE portée de la même organisation (séries existantes et, pour les types à
     * portée entrepôt, préfixes courants des autres entrepôts). Une même portée peut le reprendre.
     * Sert à la saisie d'un entrepôt et à la création d'une série.
     *
     * @param  int  $scopeId  Portée qui veut utiliser le préfixe (id de l'entrepôt, 0 pour l'organisation).
     */
    public function prefixIsAvailable(int $organisationId, string $type, string $prefix, int $scopeId): bool
    {
        $usedBySequence = DB::table('document_sequences')
            ->where('organisation_id', $organisationId)
            ->where('document_type', $type)
            ->where('prefix', $prefix)
            ->where('scope_id', '!=', $scopeId)
            ->exists();

        if ($usedBySequence) {
            return false;
        }

        $column = self::WAREHOUSE_PREFIX_COLUMNS[$type] ?? null;

        if ($column === null) {
            return true;
        }

        return ! DB::table('warehouses')
            ->where('organisation_id', $organisationId)
            ->whereNull('deleted_at')
            ->where($column, $prefix)
            ->where('id', '!=', $scopeId)
            ->exists();
    }

    /**
     * Numéro tel qu'affiché à l'utilisateur : sans tirets. Seul endroit où les tirets sont retirés.
     */
    public static function display(string $reference): string
    {
        return str_replace('-', '', $reference);
    }

    // ─── Privé ────────────────────────────────────────────────────────────────

    /**
     * Vérifie la cohérence entre le type de document et sa portée.
     *
     * @throws InvalidArgumentException
     */
    private function assertScope(string $type, int $scopeId): void
    {
        $isOrganisationType = $type === self::ORGANISATION_TYPE;

        if (! $isOrganisationType && ! array_key_exists($type, self::WAREHOUSE_PREFIX_COLUMNS)) {
            throw new InvalidArgumentException("Unknown document type '{$type}'.");
        }

        if ($isOrganisationType && $scopeId !== 0) {
            throw new InvalidArgumentException("Document type '{$type}' is scoped to the organisation (scope 0).");
        }

        if (! $isOrganisationType && $scopeId <= 0) {
            throw new InvalidArgumentException("Document type '{$type}' requires a warehouse id.");
        }
    }

    /**
     * Crée la série si elle n'existe pas, en copiant les réglages courants (préfixe, année, largeur) :
     * c'est ce qui fige le format pour toute l'année.
     *
     * @throws InvalidArgumentException Entrepôt inconnu de l'organisation.
     * @throws DomainException Préfixe déjà utilisé par une autre portée.
     */
    private function ensureSeries(Organisation $organisation, string $type, int $scopeId, int $year): void
    {
        $key = $this->seriesKey($organisation->id, $type, $scopeId, $year);

        if (DB::table('document_sequences')->where($key)->exists()) {
            return;
        }

        $prefix = $this->currentPrefix($organisation, $type, $scopeId);

        if (! $this->prefixIsAvailable($organisation->id, $type, $prefix, $scopeId)) {
            throw new DomainException("Prefix '{$prefix}' is already used by another scope for '{$type}'.");
        }

        try {
            DB::table('document_sequences')->insert([
                ...$key,
                'prefix' => $prefix,
                'year_format' => $organisation->doc_year_format,
                'counter_width' => $organisation->doc_counter_width,
                'last_value' => 0,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Seul cas toléré : la série vient d'être créée par une transaction concurrente.
            // Toute autre erreur remonte. La ligne est verrouillée juste après.
        }
    }

    /**
     * Préfixe actuellement configuré pour cette portée.
     *
     * @throws InvalidArgumentException Entrepôt inconnu de l'organisation (ou supprimé).
     */
    private function currentPrefix(Organisation $organisation, string $type, int $scopeId): string
    {
        if ($type === self::ORGANISATION_TYPE) {
            return $organisation->doc_prefix_purchase;
        }

        $prefix = DB::table('warehouses')
            ->where('id', $scopeId)
            ->where('organisation_id', $organisation->id)
            ->whereNull('deleted_at')
            ->value(self::WAREHOUSE_PREFIX_COLUMNS[$type]);

        if ($prefix === null) {
            throw new InvalidArgumentException("Warehouse {$scopeId} not found for organisation {$organisation->id}.");
        }

        return $prefix;
    }

    /**
     * Colonnes qui identifient une série.
     *
     * @return array<string, int|string>
     */
    private function seriesKey(int $organisationId, string $type, int $scopeId, int $year): array
    {
        return [
            'organisation_id' => $organisationId,
            'document_type' => $type,
            'scope_id' => $scopeId,
            'year' => $year,
        ];
    }

    /**
     * Assemble le numéro à partir des valeurs FIGÉES de la série.
     * L'année est celle de la série ; le mois vient de l'instant du document (fuseau de l'organisation).
     */
    private function format(object $series, CarbonImmutable $local, int $value): string
    {
        $year = (int) $series->year_format === 2
            ? sprintf('%02d', (int) $series->year % 100)
            : (string) (int) $series->year;

        $counter = str_pad((string) $value, (int) $series->counter_width, '0', STR_PAD_LEFT);

        return $series->prefix.'-'.$year.'-'.$local->format('m').'-'.$counter;
    }
}
