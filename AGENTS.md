# AGENTS.md : comment travailler avec moi

## Collaboration

- Réponds en français. Je suis développeur : sois clair et concis.
- Avance une étape à la fois.
- Explique le quoi et le pourquoi, puis attends mon accord.
- En cas de doute, pose une question au lieu de supposer.

## Code

- Ne modifie aucun fichier : montre le code ou le `.md` complet, je le place moi-même.
- Le repo est une base, pas la vérité : demande la version actuelle d'un fichier avant de proposer une modification.
- Indique le fichier et l'endroit exact où coller.
- Explique brièvement le code et dis comment le tester.
- Ne demande jamais le contenu de `.env`, de mots de passe ou de clés.

## Périmètre

- Travaille par petits batches, terminés et testés.
- Touche uniquement au code du batch en cours, sans refactoring non demandé.

## Qualité

- Reste cohérent avec le contexte global du projet et évite la dette technique.
- Valide toute entrée externe.
- Aucun secret en dur : variables d'environnement et `.env.example`.
- N'avale jamais une erreur en silence.
- Commente brièvement chaque fonction et endpoint : rôle, entrées, sorties, erreurs, et le pourquoi s'il n'est pas évident.

## Choix techniques

- Ne choisis jamais la stack seul.
- N'invente jamais une API ou une fonction : en cas de doute, dis-le.
- Avant une fonctionnalité courante, cherche une librairie fiable, vérifie sa doc et sa version, puis compare : l'utiliser, l'adapter ou coder soi-même.
- Justifie toute nouvelle dépendance.
- Conçois les modules et la base pour le produit final : ce qui est dur à migrer se fait dès la v1.

## Économie de contexte

- À la reprise, lis d'abord `docs/handoff.md`.
- Lis les autres fichiers seulement si la tâche l'exige.
- Ne relis pas un fichier déjà lu, sauf s'il a changé.

## Où chercher

- Règles du projet (stack, commandes, interdits) : `docs/agent_instructions.md`
- Besoin et règles métier : `docs/context.md`
- Architecture : `docs/system-design.md`
- Décisions : `docs/adr/`
- Produit et design : `PRODUCT.md`, `DESIGN.md`

## Skills

- Début ou reprise d'un projet : `/project-workflow`
- Module terminé et validé : `/project-docs`, en français (anglais seulement sur demande)

## Fin d'étape ou de session

- Attends que j'aie testé et confirmé.
- Propose un message de commit.
- Propose la mise à jour de `docs/handoff.md` : fait, état, prochaine action.
