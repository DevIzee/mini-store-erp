<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Http\Responses\ApiResponse;
use App\Modules\Core\Models\FiscalYear;
use App\Modules\Core\Models\Organisation;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckFiscalYear
{
    /**
     * Vérifie qu'un exercice fiscal OUVERT couvre la date du jour avant toute écriture financière.
     *
     * Appliqué sur : sales, proformas, stock_entries, stock_reconciliations, purchase_orders.
     * NON appliqué sur : catalogue, tiers, utilisateurs, paramètres.
     *
     * Doit s'exécuter APRÈS `set.tenant` (le tenant doit être lié à l'application).
     * La date du jour est celle du fuseau de l'organisation.
     *
     * Mode `simple` : si aucun exercice ne couvre la date, il est créé et les exercices
     * précédents encore ouverts dont la date de fin est passée sont clos dans la même transaction ;
     *
     * un exercice clôturé qui couvre la date reste un refus.
     *
     * Mode `managed` : l'exercice doit déjà exister.
     *
     * Injecte current_fiscal_year_id dans la requête pour éviter une seconde requête DB dans le controller.
     *
     * Erreurs : 422 FISCAL_YEAR_CLOSED si aucun exercice ouvert ne couvre la date.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organisation = Organisation::findOrFail(app('tenant_id'));
        $today = CarbonImmutable::now($organisation->timezone);

        $fiscalYear = $this->resolve($organisation, $today);

        if ($fiscalYear === null) {
            return ApiResponse::error('FISCAL_YEAR_CLOSED', 'errors.fiscal_year_closed', 422);
        }

        // Disponible via $request->current_fiscal_year_id dans les controllers
        $request->merge(['current_fiscal_year_id' => $fiscalYear->id]);

        return $next($request);
    }

    /**
     * Exercice ouvert à utiliser pour la date du jour, ou null si la requête doit être refusée.
     */
    private function resolve(Organisation $organisation, CarbonImmutable $today): ?FiscalYear
    {
        $covering = $this->covering($organisation, $today);

        if ($covering->isNotEmpty()) {
            // Un exercice ouvert qui couvre la date l'emporte ; s'il n'y a que des exercices clos : refus.
            return $covering->firstWhere('status', 'open');
        }

        if ($organisation->fiscal_year_mode !== 'simple') {
            return null;
        }

        return $this->createFor($organisation, $today);
    }

    /**
     * Exercices de l'organisation qui couvrent la date du jour.
     *
     * @return Collection<int, FiscalYear>
     */
    private function covering(Organisation $organisation, CarbonImmutable $today): Collection
    {
        $date = $today->toDateString();

        return FiscalYear::query()
            ->where('organisation_id', $organisation->id)
            ->whereDate('starts_at', '<=', $date)
            ->whereDate('ends_at', '>=', $date)
            ->get();
    }

    /**
     * Mode simple : crée l'exercice qui couvre la date, du dernier anniversaire de
     * fiscal_year_start (jour et mois) à la veille du suivant. Nom « Exercice AAAA » (année de début).
     * Clôt dans la même transaction les exercices précédents encore ouverts dont la date de fin est
     * passée : personne ne gère les exercices en mode simple. Si l'une des deux écritures échoue,
     * l'autre est annulée.
     */
    private function createFor(Organisation $organisation, CarbonImmutable $today): ?FiscalYear
    {
        $start = $this->startOnOrBefore($organisation, $today);

        try {
            return DB::transaction(function () use ($organisation, $today, $start) {
                $fiscalYear = FiscalYear::create([
                    'organisation_id' => $organisation->id,
                    'name' => 'Exercice '.$start->year,
                    'starts_at' => $start->toDateString(),
                    'ends_at' => $start->addYear()->subDay()->toDateString(),
                    'status' => 'open',
                ]);

                FiscalYear::query()
                    ->where('organisation_id', $organisation->id)
                    ->where('status', 'open')
                    ->whereDate('ends_at', '<', $today->toDateString())
                    ->update(['status' => 'closed']);

                return $fiscalYear;
            });
        } catch (UniqueConstraintViolationException) {
            // Seul cas toléré : une requête concurrente vient de créer cet exercice (unicité
            // organisation + nom). On relit l'état réel ; toute autre erreur remonte.
            return $this->covering($organisation, $today)->firstWhere('status', 'open');
        }
    }

    /**
     * Dernier anniversaire (jour et mois de fiscal_year_start) qui n'est pas dans le futur.
     * Un 29 février devient le 28 les années non bissextiles.
     */
    private function startOnOrBefore(Organisation $organisation, CarbonImmutable $today): CarbonImmutable
    {
        $month = $organisation->fiscal_year_start->month;
        $day = $organisation->fiscal_year_start->day;

        $candidate = $this->anniversary($today->year, $month, $day);

        return $candidate->toDateString() > $today->toDateString()
            ? $this->anniversary($today->year - 1, $month, $day)
            : $candidate;
    }

    private function anniversary(int $year, int $month, int $day): CarbonImmutable
    {
        $first = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'UTC');

        return $first->setDay(min($day, $first->daysInMonth));
    }
}
