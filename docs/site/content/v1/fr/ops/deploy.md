---
updated: 2026-12-04
---

Comment mettre l'application en ligne. **Rien n'est encore déployé** : cette page liste ce qu'il faut préparer et décider avant le premier déploiement. La procédure détaillée sera écrite et vérifiée à ce moment-là.

:::warning Ne déployez pas tel quel
Plusieurs protections sont absentes (CORS, journaux d'audit, accès du SuperAdmin : voir [Points critiques](page:ref/critical)). Le projet n'a pas non plus d'outil pour créer la première organisation en production.
:::

## Ce qu'il faut décider

| Question                   | État                                                                                                                               |
| -------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| Hébergeur de l'API         | Pas encore choisi. La cible visée est un hébergement modeste (hébergement mutualisé ou petit serveur), sans service supplémentaire |
| Hébergement de l'interface | Pas encore choisi. Elle sera servie sur un domaine distinct de l'API                                                               |
| Base de données            | MySQL. Aucune base de production n'existe                                                                                          |
| Domaines                   | À définir : un domaine pour l'interface et un pour l'API                                                                           |
| Sauvegardes                | À définir : une seule base à sauvegarder, à tester régulièrement par une restauration                                              |

## Variables d'environnement de production

À renseigner dans le fichier `backend/.env` du serveur (jamais dans le dépôt) :

| Variable                                  | Valeur en production                                                                                       |
| ----------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| `APP_ENV`                                 | `production`                                                                                               |
| `APP_DEBUG`                               | `false` : sinon les erreurs détaillées s'affichent aux utilisateurs                                        |
| `APP_URL`                                 | L'adresse de l'API                                                                                         |
| `APP_KEY`                                 | Une clé générée une seule fois (`php artisan key:generate`) ; ne la changez plus, elle chiffre les données |
| `DB_*`                                    | Les accès à la base MySQL de production                                                                    |
| `SANCTUM_STATEFUL_DOMAINS`                | Le domaine de l'interface                                                                                  |
| `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE` | Réglés pour le domaine et pour le HTTPS                                                                    |
| `AUTH_LOGIN_MAX_ATTEMPTS`                 | Tentatives de connexion par minute (5 par défaut)                                                          |

## Étapes de mise en ligne (à vérifier au premier déploiement)

Ces commandes sont les commandes standard de Laravel ; aucune n'a encore été essayée sur un serveur.

```bash title="Sur le serveur, dans backend/"
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

:::critical Jamais `migrate:fresh` ni `--seed` en production
`migrate:fresh` efface toute la base. Les seeders créent des comptes de démonstration avec un mot de passe connu : ils ne doivent jamais tourner en production.
:::

## Ce qui reste à construire avant la production

- Une façon de **créer la première organisation** et son Admin (l'action de création d'organisation et le compte SuperAdmin ne sont pas codés).
- La **configuration CORS** et les **journaux d'audit**.
- Un **processus de file d'attente** supervisé, le jour où un traitement différé existera (l'import CSV, par exemple). Aucun n'est codé aujourd'hui.
- Une **sauvegarde automatique** de la base.

## Maintenance

`php artisan down` met l'application en maintenance, et `php artisan up` la remet en ligne. L'API répond alors avec le code HTTP 503 ; le format exact de cette réponse n'a pas été vérifié.
