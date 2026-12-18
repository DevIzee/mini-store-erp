---
updated: 2026-12-04
verified: 2026-12-04
---
Où en est l'interface, le système de design à respecter, et les règles à suivre quand on écrira les premiers écrans.

:::note Technologie du front à confirmer
Le front est prévu en Vue 3 et Vite, mais le choix pourra être revu avant le premier écran. Ce qui suit décrit l'état actuel et les règles prévues.
:::

## État actuel

Le dossier `frontend/` contient seulement le **gabarit de départ** de Vite : une page de démonstration.

| Élément | Contenu |
|---|---|
| `src/main.js` | Monte l'application Vue |
| `src/App.vue` | Affiche le composant de démonstration |
| `src/components/HelloWorld.vue` | Page d'accueil du gabarit (à remplacer) |
| `src/style.css` | Styles du gabarit |
| `vite.config.js` | Configuration de Vite avec le plugin Vue |
| Dépendances | Vue 3, Vite 8, `@vitejs/plugin-vue`, gérées par pnpm |

Il n'y a pas encore de routeur, de gestion d'état, de traductions, de tests ni de client d'API. Il n'y a ni application mobile ni site vitrine.

## Outils prévus

D'après la méthode de travail du projet (`docs/agent_instructions.md`) :

| Besoin | Outil prévu |
|---|---|
| État global | Pinia |
| Style | Tailwind CSS |
| Traductions | vue-i18n, avec `locales/en.json` et `locales/fr.json` |
| Tests | Vitest et Vue Test Utils |
| Icônes | Heroicons v2 (trait fin par défaut, plein pour les états actifs) |

Chaque nouvelle dépendance doit être justifiée avant d'être ajoutée.

## Le système de design

Il est défini dans `DESIGN.md` à la racine du dépôt. Résumé :

| Sujet | Règle |
|---|---|
| Principes | Clarté avant esthétique ; contraste élevé (au moins 4,5:1 pour le texte, 3:1 pour les éléments d'interface) ; compact pour la gestion, aéré pour la caisse ; propre à l'impression comme à l'écran |
| Couleur principale | Bleu `#2563EB` (boutons, liens actifs) |
| Neutres | Gris-bleu : `#1E293B` pour le menu latéral, `#F8FAFC` pour le fond de page |
| États | Succès `#16A34A`, avertissement `#D97706`, erreur `#DC2626` |
| Accent « stock » | Teal `#0D9488` |
| Polices | Inter pour le texte, JetBrains Mono pour le code, Courier New pour les tickets |
| Espacement | Multiples de 4 px |
| Points de rupture | Mobile sous 640 px (caisse, terrain), tablette de 640 à 1024 px, bureau au-dessus |
| Mise en page | Menu latéral de 240 px sur bureau, barre inférieure sur mobile |
| Boutons | Hauteur de 36 px, et de 48 px pour la caisse |

Les valeurs doivent être déclarées en variables CSS dans un fichier `frontend/src/tokens.css`, importé en tête de `style.css`. Ce fichier n'existe pas encore. Cette documentation a son propre thème, distinct de celui de l'application.

## Règles à respecter

:::critical L'affichage suit les permissions, pas le titre du rôle
Un bouton, un onglet ou une section apparaît parce que l'utilisateur a la permission correspondante (la liste est renvoyée à la connexion et par `GET /api/v1/auth/me`). Cacher un élément côté interface ne protège rien : le serveur vérifie toujours le droit.
:::

- **Aucun texte en dur** : toute chaîne passe par une clé de traduction, nommée `module.contexte.clé`, avec les deux fichiers de langue. L'interface est entièrement en français.
- **S'appuyer sur `error`, pas sur `message`** : l'API renvoie un code d'erreur stable. Un code `SESSION_EXPIRED` ou `UNAUTHENTICATED` ramène à l'écran de connexion ; `CSRF_TOKEN_MISMATCH` demande de redemander le cookie CSRF puis de rejouer la requête.
- **Dates** : l'API les renvoie en UTC au format ISO 8601. L'interface les convertit dans le fuseau de l'utilisateur.
- **Montants** : en XOF, sans décimale à l'affichage. L'écran de vente montre au client le total HT, la TVA et le total TTC avant validation.
- **Impression** : les pages (ticket 80 mm, facture A4, facture double, bon de livraison, bon de commande) sont dessinées en code et imprimées par le navigateur. Le modèle choisi par l'organisation est une clé : si elle ne correspond à aucun modèle connu, on utilise le modèle par défaut.
- **Comportements adaptatifs** (par exemple le lecteur de code-barres) : la détection de l'appareil et du mode de saisie se fait dans le magasin d'état, pas dans les composants.
- **Performance et accessibilité** : chaque module se charge à la demande ; objectifs de chargement : affichage principal sous 2,5 s, décalage de mise en page inférieur à 0,1, réactivité sous 200 ms ; accessibilité WCAG 2.1 niveau AA.
- **Écrans clés** : la vente rapide ne doit charger aucun élément secondaire (alertes, statistiques), pour rester fluide même en 3G.

## Textes et langues

Les fichiers de traduction auront une clé par texte, en `fr` (langue principale) et en `en`. Les messages qui viennent de l'API sont déjà traduits par le serveur ; l'interface n'a donc à traduire que ses propres libellés.
