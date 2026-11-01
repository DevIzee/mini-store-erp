<?php

namespace Tests;

use App\Modules\Core\Models\Organisation;
use App\Modules\Core\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Simule la SPA connectée en tant qu'utilisateur de $org (tenant_id en session, ADR-002).
     * À appeler APRÈS la création des données du test : la requête lie le tenant à l'application.
     *
     * @param  string  $language  users.language de l'utilisateur. « en » par défaut : les tests
     *                            comparent des messages en littéral, et users.language l'emporte sur
     *                            Accept-Language (SetLocale).
     */
    protected function asUserOf(Organisation $org, string $language = 'en'): static
    {
        /** @var User $user */
        $user = User::factory()->create(['organisation_id' => $org->id, 'language' => $language]);

        return $this->actingAs($user)
            ->withSession(['tenant_id' => $org->id])
            ->withHeaders(['Referer' => 'http://localhost']);
    }
}
