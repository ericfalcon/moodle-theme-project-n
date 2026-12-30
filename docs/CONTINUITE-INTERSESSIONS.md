# Project N — Continuité intersessions

**Document de reprise obligatoire.** À consulter au début de chaque nouvelle conversation ou reprise de travail sur le dépôt.

## 1. Règle de continuité

Le travail ne doit pas dépendre de la mémoire de la conversation. Ce dépôt est la source de vérité opérationnelle : décisions, contraintes, état des branches, commits, tests, anomalies connues et prochaines actions doivent être consignés ici ou dans le document métier concerné.

À chaque étape significative :
1. relire l'état GitHub réel (branche, commit, PR, workflows et jobs) ;
2. relire les documents P0/P1/P2 pertinents avant toute recherche externe ;
3. consigner les décisions, les changements effectués, les résultats vérifiés et les points non vérifiés ;
4. indiquer le prochain travail concret et les dépendances ;
5. ne jamais présenter une hypothèse, une analyse statique ou un workflow encore en cours comme une validation réussie.

## 2. Documentation à consulter avant toute recherche Web

Commencer par le répertoire [docs](https://github.com/ericfalcon/moodle-theme-project-n/tree/main/docs), puis consulter selon le sujet :
- [P0-CADRAGE.md](P0-CADRAGE.md) — objectifs et décisions de conception ;
- [P0-MATRICE-COMPATIBILITE.md](P0-MATRICE-COMPATIBILITE.md) — versions et compatibilité ;
- [P0-COMPARAISON-VERSIONS-MOODLE-IOMAD.md](P0-COMPARAISON-VERSIONS-MOODLE-IOMAD.md) — écarts entre versions ;
- [P0-REX-EPURE-PROJECTN.md](P0-REX-EPURE-PROJECTN.md) — retour d'expérience Épure ;
- [P1-CI-TESTS.md](P1-CI-TESTS.md) — stratégie de tests et dépôts sources ;
- les documents P2/P3 correspondant à la fonctionnalité en cours.

Ne pas refaire une recherche déjà documentée sans vérifier d'abord si le dépôt ou les sources ont évolué.

## 3. Dépôts sources de référence

Les forks de l'utilisateur sont les sources de référence pour les comparaisons et les tests :
- [ericfalcon/moodle](https://github.com/ericfalcon/moodle) — fork Moodle à jour ;
- [ericfalcon/iomad](https://github.com/ericfalcon/iomad) — fork Iomad à jour, contenant notamment des modifications personnelles à préserver ;
- [ericfalcon/moodle-theme_epure](https://github.com/ericfalcon/moodle-theme_epure) — référence fonctionnelle et accessibilité ; consulter notamment `amd/src/aria_repair.js` ;
- [ericfalcon/moodle-theme-iomad](https://github.com/ericfalcon/moodle-theme-iomad) — ancien thème/fork de référence à examiner si pertinent ;
- [ericfalcon/moodle-theme-project-n](https://github.com/ericfalcon/moodle-theme-project-n) — dépôt cible.

### 3.1 Forks d'autres thèmes Moodle : corpus d'analyse obligatoire

L'utilisateur indique disposer sur son compte GitHub de forks de plusieurs thèmes Moodle qui avaient provoqué des problèmes d'affichage avec Épure. Ces dépôts doivent être retrouvés et examinés : ils constituent un corpus de régression visuelle et de compatibilité, pas une simple source d'inspiration.

**Inventaire à compléter par interrogation effective de GitHub :**
| Dépôt du fork | Thème amont | Version/branche Moodle ou Iomad | Problème d'affichage observé avec Épure | Leçon / risque pour Project N | Statut |
|---|---|---|---|---|---|
| À identifier dans les dépôts GitHub de l'utilisateur | À établir | À établir | À documenter depuis le code, les commits ou les échanges | À analyser | Non commencé |

Règles d'analyse :
- ne pas deviner les noms des forks ni les causes des problèmes ;
- rechercher les dépôts de l'utilisateur, y compris les forks dont le nom diffère de celui du thème amont ;
- examiner README, branches, commits spécifiques et fichiers de configuration, SCSS, templates Mustache, renderers et JavaScript concernés ;
- comparer les mécanismes de surcharge avec Épure et Boost, puis vérifier les écarts Moodle/Iomad ;
- distinguer clairement le problème constaté, sa cause démontrée et le risque potentiel ;
- reporter les résultats dans ce document et dans le document technique concerné ;
- transformer chaque problème confirmé en scénario de non-régression (capture/DOM, test navigateur, axe-core si pertinent).

Ne pas clore cet inventaire tant que les forks pertinents n'ont pas été identifiés ou que les limites d'accès GitHub ne sont pas explicitement consignées.

**Vérification effectuée le 13 novembre 2026 :** l'action GitHub « lister les dépôts accessibles » a retourné 32 dépôts du compte `ericfalcon`. Parmi eux, les seuls dépôts explicitement identifiés comme thèmes sont :
- `ericfalcon/moodle-theme_epure` : thème Épure indépendant ;
- `ericfalcon/moodle-theme-iomad` : ancien dépôt contenant `theme/epure`, d'après son README ;
- `ericfalcon/moodle-theme-project-n` : dépôt cible.

Aucun autre fork de thème Moodle distinct n'apparaît dans cette liste accessible. En revanche, plusieurs dépôts de formats de cours existent (`moodle-format_tiles`, `moodle-format_flexsections`, `moodle-format_remuiformat`, `moodle-format_trail`) : ce ne sont pas des thèmes, mais leurs DOM/CSS peuvent avoir des effets sur la présentation des cours et ils méritent une analyse séparée dans P2.2. Cette vérification ne prouve pas l'absence d'autres dépôts privés ou non accessibles par la connexion GitHub active. Ne pas les confondre avec les forks de thèmes recherchés.

## 4. Principes techniques non négociables

- Thème Moodle-first, compatible Iomad ; Boost comme parent.
- Cibles : Moodle 4.5 à 5.3 ; Iomad 4.5 à 5.2 tant qu'une version Iomad 5.3 exploitable n'est pas disponible.
- Approche mobile-first ; prévoir la barre d'outils inférieure mobile demandée.
- Accessibilité intégrée dès la conception : clavier, lecteurs d'écran, noms accessibles, axe-core et tests réels.
- Préférer les points d'extension Moodle aux copies intégrales de templates.
- Ne pas perdre les personnalisations du fork Iomad.
- Toute analyse importante et toute décision doivent être tracées dans GitHub.
- Ne pas fusionner dans `main` sans autorisation explicite de l'utilisateur.

## 5. Discipline de validation et CI

- Toujours consulter les exécutions GitHub Actions réelles, leurs jobs, étapes et logs ; les badges et messages de commit ne suffisent pas.
- Après un échec, diagnostiquer la cause, corriger, committer et relancer les contrôles.
- Suivre le nouveau run jusqu'à son état terminal et inspecter les artefacts axe-core lorsqu'ils existent.
- Vérifier que la CI porte sur le SHA exact du dernier commit à valider.
- Une installation ou un test sur une seule version ne valide pas toute la matrice.
- Ne jamais déclarer un menu ou une interaction corrigés sans test navigateur qui reproduit l'action.
- Ne jamais annoncer « tous les tests passent » tant que tous les jobs requis sont terminés avec succès.

## 6. État de reprise — 13 novembre 2026

**Mise à jour après diagnostic CI :**
- Dernier commit de code connu : `fb980051188b982eca7b286299f9fee65a565b10` sur `feature/p2-learner-workspace`. Revalider le SHA sur GitHub avant toute action.
- Le run précédent `43422808668` (SHA `da284fd...`) a bien terminé avec des échecs navigateur : PHPUnit réussi sur les quatre plateformes ; l'étape « Run axe-core browser audit » a échoué sur Moodle 4.5, Moodle 5.3 et Iomad 4.5 ; Iomad 5.2 a été annulé. L'échec réel est l'ouverture du menu utilisateur natif, pas une erreur PHPUnit.
- Le run `43423643084` sur `ac292f8...` reproduit les échecs Moodle 4.5 et 5.3 ; Iomad 4.5 et Iomad 5.2 étaient encore en cours lors de la dernière consultation. Ne pas le considérer comme validé.
- Les captures `axe-Moodle-4.5` et `axe-Moodle-5.3` de `43422808668` contiennent des captures d'écran des violations relevées avant l'échec du menu, mais aucun rapport JSON complet n'a été conservé : le script s'arrêtait avant l'écriture du rapport.
- Correctif du script de test committé : `fb980051188b982eca7b286299f9fee65a565b10`. Il attend maintenant les modules AMD natifs `theme_boost/loader` et `core/usermenu` avant de cliquer, et conserve un rapport JSON partiel en cas d'exception. Ce changement améliore le diagnostic ; il ne constitue pas encore une correction du menu.
- Runs sur le SHA courant à suivre : qualité `43424395068`, plateforme/accessibilité `43424395033`.

- Branche de travail connue : `feature/p2-learner-workspace`.
- PR connue : [#4](https://github.com/ericfalcon/moodle-theme-project-n/pull/4).
- Dernier SHA connu dans le contexte de reprise : `da284fd4e1728a4258badb35ce081a0954e3b924`. À revalider auprès de GitHub avant toute action.
- Correctif du menu utilisateur : suppression de `templates/core/user_menu.mustache` pour laisser Moodle/Boost fournir le template natif adapté à Bootstrap 4 ou 5. Commit connu : `84d864bd7eddf69fee4c64db2011b25752dc4f85`.
- Documentation du correctif : commit connu `da284fd4e1728a4258badb35ce081a0954e3b924`.
- Runs à vérifier avant de poursuivre : plateforme/accessibilité `43422808668`, qualité `43422808652`. Leur état terminal et leur SHA doivent être vérifiés en direct ; ne pas supposer qu'ils sont encore en cours ou réussis.
- Module `amd/src/aria_repair.js` inspiré d'Épure intégré au hook ; son résultat axe-core doit être vérifié dans les rapports de CI. Ne pas confondre intégration et validation.
- Le menu utilisateur n'est considéré comme corrigé qu'après succès des tests navigateur sur les environnements cibles.

## 7. Prochaine séquence de travail

1. Vérifier l'état réel de la branche, de la PR et des runs mentionnés ci-dessus.
2. Finaliser les corrections éventuelles révélées par les tests navigateur et axe-core ; relancer et suivre la CI complète.
3. Rechercher et inventorier les forks de thèmes Moodle de l'utilisateur mentionnés en section 3.1.
4. Exploiter ces forks pour construire une matrice de risques d'affichage et de compatibilité (Boost, SCSS, Mustache, renderers, JS, navigation, menus, blocs, formats de cours).
5. Reprendre P2.2 : affichage responsive des cours, sections et activités ; couvrir formats de cours, restrictions, achèvement et interactions mobiles par des tests.
6. Mettre à jour ce document à chaque changement d'étape ou de priorité.

## 8. Format de mise à jour du journal

Pour chaque reprise importante, ajouter une entrée datée :
- **Branche / SHA :**
- **Travail réalisé :**
- **Fichiers et documents modifiés :**
- **Tests lancés :**
- **Résultats observés (avec liens de runs) :**
- **Anomalies restantes :**
- **Prochaine action :**


## 9. Reprise du 15 novembre 2026

- **Branche / SHA de départ :** `feature/p2-learner-workspace` / `9907607070b13b4e2242e89886d1be07954fff98`.
- **PR :** [#4](https://github.com/ericfalcon/moodle-theme-project-n/pull/4), toujours en brouillon et non fusionnée au début de la reprise.
- **Runs constatés sur le SHA de départ :** `43640443069` (plateforme/accessibilité) et `43640443074` (qualité) sont signalés en échec par GitHub ; les API de jobs ne retournent toutefois aucune étape ni log exploitable. Les jobs ont été relancés pour obtenir une exécution diagnostiquable ; ces tentatives concernent le SHA antérieur.
- **Travail ajouté :** `tests/ci/learner-course-check.cjs` valide un parcours apprenant authentifié sur les cours `topics` et `weeks`, la visibilité des activités et l'absence de débordement horizontal aux quatre largeurs de référence.
- **Workflow :** une étape dédiée lance ce contrôle après le démarrage du serveur. Les variables écrites par `prepare-learner.php` dans `GITHUB_ENV` sont héritées par le processus Node ; elles ne sont pas réinjectées via les expressions `${{ env.* }}`.
- **Documentation :** `docs/P2-ESPACE-APPRENANT.md` section 12 et `ROADMAP.md` mis à jour.
- **Tests :** aucune nouvelle validation runtime n'est revendiquée à ce stade. La CI doit être lue sur le SHA final après les commits de cette reprise.
- **Limites restantes :** format `singleactivity`, sections à disponibilité conditionnelle, formats tiers, notifications natives et tests manuels clavier/lecteurs d'écran.
- **Prochaine action :** vérifier les nouveaux runs de la tête de branche, corriger chaque échec à partir des logs, puis compléter le scénario `singleactivity` et les restrictions de section.


## Reprise du 15 novembre 2026 — ajout des scénarios P2.2

La PR #4 reste ouverte en brouillon, non fusionnée, sur `feature/p2-learner-workspace`. La tête vérifiée avant les nouveaux changements était `262a5202d6a99d77bbb4d8ad30dc1a8cc7111aeb` ; PR toujours `mergeable:true` et `merged:false`.

### État CI constaté

Les exécutions associées à cette tête (`43745963514`, qualité ; `43745963487`, plateformes) sont terminées en échec. Les trois contrôles de syntaxe PHP 8.1/8.2/8.3 sont en échec ; les quatre jobs de référence Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2 sont également en échec. La matrice complète planifiée/manuelle est ignorée, conformément au déclenchement. Les endpoints de journaux GitHub renvoient `BlobNotFound` et les étapes ne sont pas disponibles via l'API utilisée : la cause précise n'est donc pas établie. Le statut combiné de la tête ne retourne aucun check exploitable.

### Modifications depuis la tête vérifiée

- `tests/ci/prepare-learner.php` : ajout de deux sections soumises à disponibilité par date et d'un cours `singleactivity` avec activité Page principale ; réutilisation idempotente du modèle de ressource Page.
- `tests/ci/learner-course-check.cjs` : vérification des deux états de disponibilité, du parcours natif de redirection `singleactivity` et du reflow responsive.

Les commits de ce lot sont `107363e`, `d01c819`, `a554d1f` et `2de9d12` (préparation de la fixture, contrôle singleactivity, contrôle des restrictions et idempotence). La tête actuelle doit être relue sur GitHub avant tout nouveau changement ; aucune exécution CI postérieure à ces commits n'a encore été vérifiée ici.

### Prochaine étape obligatoire

1. Vérifier la tête exacte et les nouveaux workflows déclenchés par la PR.
2. Obtenir les journaux de syntaxe PHP et de chaque plateforme ; ne pas déduire la cause de l'échec à partir du seul statut.
3. Corriger les défauts révélés, puis vérifier les quatre jobs de référence et les rapports axe-core.
4. Si les journaux restent indisponibles, ajouter un diagnostic explicite au workflow sans désactiver les contrôles.
5. Ne fusionner dans `main` qu'après réussite réelle de tous les jobs requis et revue des parcours P2.2.


## État après ajout des scénarios P2.2 — 15 novembre 2026, 18:43 UTC

Tête de PR #4 vérifiée : `7ad63f21ab690410da3a1de49fedf3c373111530`. PR ouverte, brouillon, non fusionnée, base `main`, `mergeable:true`, `merged:false`.

Les commits de cette reprise couvrent : `107363e` (fixtures disponibilité + singleactivity), `d01c819` (parcours Playwright singleactivity), `a554d1f` (assertions disponibilité remplie/non remplie), `2de9d12` (idempotence du modèle Page), `df064d1`, `a96abfc`, `35d0924` (documentation), `f86aa10` et `7ad63f2` (diagnostics syntaxe PHP).

### CI du SHA courant

GitHub Actions a créé les runs : qualité `43748266551` (run 171), échec sur PHP 8.1, 8.2 et 8.3 ; plateformes `43748266547` (run 166), échec sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2 ; matrice complète ignorée.

Les résumés d'étapes sont vides via l'API connectée. Le téléchargement des journaux renvoie `BlobNotFound` pour chaque job ; aucun artefact de diagnostic PHP n'est retourné. La cause des échecs n'est donc pas démontrée. Ne pas conclure à un défaut de syntaxe du code sans le journal correspondant.

**Décision :** ne pas fusionner. Les nouveaux scénarios sont codés, mais leur exécution réelle n'est pas prouvée. Prochaine action : récupérer les logs/artefacts directement dans l'interface GitHub Actions ou réexécuter les jobs lorsque le stockage des logs est disponible ; corriger la première étape en échec puis relancer la matrice.


## Reprise CI P2.2 — 15 novembre 2026 (soir)

La tête de PR #4 a été vérifiée : `170c5eaa17b666251f47e0efde73e3b34e76d76d`. Les workflows associés (runs `43748347207` et `43748347132`) échouaient sur les trois versions PHP et les quatre plateformes. Les API GitHub renvoient `BlobNotFound` pour les journaux de jobs, `steps` vides et aucun artefact de diagnostic ; la cause ne peut donc pas être attribuée avec certitude.

L'inspection du workflow a néanmoins révélé une régression certaine dans le contrôle de locale : l'expression grep avait deux antislashs (`^en_AU\\.utf8$`) au lieu d'un (`^en_AU\.utf8$`). Correction appliquée dans `.github/workflows/platform-test-reusable.yml`, commit `eca9a36a4ae3bcd5f0ff3e4fea549dc3e3465a4d`.

Les nouveaux runs sur ce commit (`43768859851` plateformes et `43768859847` qualité) échouent également ; leurs journaux sont encore inaccessibles. Les jobs ont été relancés via GitHub Actions ; vérifier leur nouvel état et récupérer les logs dès qu'ils sont disponibles. La correction de locale ne suffit donc pas à expliquer les échecs de tous les jobs. Ne pas fusionner avant diagnostic et CI verte.


## Correctif de compatibilité PHPUnit et conservation des diagnostics — 15 novembre 2026

Après inspection du workflow réutilisable `.github/workflows/platform-test-reusable.yml`, un risque de compatibilité certain a été corrigé : `--fail-on-empty-test-suite` était transmis sans condition, alors que la cible Moodle/Iomad 4.5 utilise PHPUnit 9. Cette option n'est pas disponible sur PHPUnit 9. Le workflow n'ajoute désormais cette option qu'à partir de PHPUnit 10 ; pour PHPUnit 9, il exécute d'abord `--list-tests` et vérifie qu'au moins un test Project N est découvert. La sortie de découverte et d'exécution est conservée dans des fichiers de diagnostic.

Un artefact `platform-diagnostics-*` est désormais téléversé avec `if: always()` pour conserver les sorties PHPUnit et le journal du serveur même si les tests échouent. Modifications : commits `a1deeb146e88f573041fe6026b2b6f21a5fd6cda` puis `20d1c31760582de4a94a1d081bb7015befd14285`.

Cette anomalie ne suffit pas à expliquer les échecs des trois jobs de syntaxe PHP ; ceux-ci restent à diagnostiquer. Les runs précédents échouent tous avant qu'on puisse obtenir leurs étapes ou journaux via le connecteur (`BlobNotFound`). La tête actuelle `20d1c31760582de4a94a1d081bb7015befd14285` doit encore être exécutée : aucun run PR n'était remonté immédiatement après le push. Aucun test n'est déclaré vert et aucune fusion n'est autorisée à ce stade.


## Confirmation du défaut d'exécution GitHub Actions — 15 novembre 2026, 22:26 UTC

Les workflows de la tête `3a5d6c1a0c51ef0db80fc9bc8311d57f175f839e` sont `43769167853` (plateformes) et `43769167847` (qualité). Pour les 7 jobs en échec, l'API GitHub renvoie `steps: []` ou aucun détail de job ; les logs renvoient `BlobNotFound` et les deux runs n'ont aucun artefact. Il n'y a donc aucune étape PHP, installation Moodle/Iomad, PHPUnit ou Playwright dont l'échec puisse être imputé au code : les jobs ne fournissent aucun indice d'exécution. Cela pointe vers un échec de démarrage/initialisation des jobs GitHub Actions, mais la cause infrastructure exacte n'est pas exposée.

Les jobs en échec ont été relancés. Sur la relance, les quatre jobs plateformes sont déjà retombés en échec avec `steps: []` ; les trois jobs qualité étaient encore `queued` lors de la dernière lecture. Vérifier leur état avant toute conclusion. Ne pas multiplier les modifications de code tant que GitHub ne fournit pas d'étapes ou de logs. La correction PHPUnit 9 reste une mesure de compatibilité préventive, pas une cause démontrée des échecs actuels.


## Vérification complémentaire CI — 15 novembre 2026, 22:27 UTC

- **Branche / SHA :** `feature/p2-learner-workspace` / `0d1a5c88b5176d342dbadd32a0b8abe1893719ac`.
- **PR #4 :** ouverte, draft, non fusionnée, `mergeable:true`.
- **Nouveaux runs sur le SHA courant :** qualité `43769234522` (run 179), plateformes `43769234551` (run 174). Les deux sont terminés en échec.
- **Jobs qualité :** PHP 8.1 `132981173692`, PHP 8.2 `132981173923`, PHP 8.3 `132981173943` — tous en échec.
- **Jobs plateformes :** Iomad 5.2 `132981173913`, Moodle 4.5 `132981174063`, Moodle 5.3 `132981174095`, Iomad 4.5 `132981174190` — tous en échec ; matrice complète ignorée.
- **Diagnostic :** pour les sept jobs en échec, l'API renvoie un tableau d'étapes vide et le téléchargement de logs renvoie `BlobNotFound` (404). Aucun artefact récupérable. Le problème se reproduit donc sur deux nouveaux runs déclenchés par le SHA final, y compris les jobs PHP de syntaxe indépendants des plateformes.
- **Inspection statique des workflows :** les deux workflows utilisent `runs-on: ubuntu-latest`, avec des étapes explicites ; aucune erreur YAML manifeste n'a été identifiée lors de cette lecture. Le workflow qualité expose également `workflow_dispatch`, mais aucun outil connecté ne permet ici de le déclencher. Le connecteur ne donne pas accès aux détails d'état des runners GitHub hébergés.
- **Conclusion prudente :** aucun élément ne permet d'attribuer ces échecs au code PHP, aux tests Moodle ou à axe-core, puisque aucune étape de job n'est exposée. L'hypothèse d'un problème d'exécution/initialisation GitHub Actions reste plausible mais non démontrée. Ne pas multiplier les modifications de code à l'aveugle.
- **Action suivante :** vérifier dans l'interface Actions GitHub les détails de ces runs (notamment les annotations système et la raison de fin des jobs), puis relancer depuis GitHub si nécessaire. Une fois les logs accessibles, corriger le premier défaut réel. Aucun test n'est validé par ces exécutions et aucune fusion ne doit être faite.


## Diagnostic approfondi des jobs GitHub Actions — 15 novembre 2026

L'inspection directe des réponses REST GitHub des runs `43769355760` (qualité) et `43769355921` (plateformes), sur le SHA `746da4e25f5ebb3d5e060e1047e86c7e0efc7cf4`, apporte un élément déterminant :

- Les sept jobs échoués ont tous `steps: []`.
- Les sept jobs ont `runner_id: 0`, `runner_name: ""`, `runner_group_id: 0` et `runner_group_name: ""`.
- Chaque job a été créé, démarré et terminé en environ deux secondes (22:27:05–22:27:08 UTC).
- Les jobs ne sont donc pas arrivés à une exécution sur un runner GitHub Actions identifié. Ce constat est beaucoup plus précis qu'une simple absence de logs : aucun runner n'a été attribué dans les données renvoyées par GitHub.
- Les deux workflows ont été relancés une nouvelle fois avec succès via l'API (requêtes de relance acceptées). Il faut contrôler les nouvelles tentatives avant toute conclusion définitive.
- La PR #4 est toujours en draft et non fusionnée. Aucun changement du code applicatif n'est justifié par ces échecs pré-runner.

**Conclusion opérationnelle :** le blocage observé se situe au niveau de l'attribution/initialisation des runners GitHub Actions, et non dans une étape PHP, PHPUnit, Moodle ou axe-core. La cause racine du refus d'attribution reste à déterminer côté GitHub. Si la nouvelle tentative reproduit `runner_id: 0`, escalader vers l'état du service GitHub Actions ou les limites/paramètres d'exécution du dépôt ; ne pas retoucher le thème pour traiter ce symptôme.

## 7. Reprise et vérification — 26 décembre 2026

### État GitHub vérifié
- Dépôt public : `ericfalcon/moodle-theme-project-n`.
- `main` pointe sur `e33a3b59055f0ad3f0048e3a79071d32fc0882ed`.
- PR #4 est toujours ouverte en brouillon, de `feature/p2-learner-workspace` vers `main`.
- Tête PR : `e17c5f7c9b99c6a3123abd1d1b364442a4efc9da`.
- La comparaison GitHub indique 115 commits en avance et 1 commit de retard par rapport à `main`. La PR est déclarée mergeable, mais la branche doit être resynchronisée avant fusion.
- Le dernier workflow complet de matrice sur `main` (run `50784781155`, SHA `e33a3b5...`, 21/12/2026) réussit sur Moodle 4.5 à 5.3 et Iomad 4.5 à 5.2. PHPUnit réussit partout ; axe-core est exécuté et réussit sur Moodle 5.3 et Iomad 5.2 seulement. Les audits navigateur des deux autres plateformes sont donc encore absents de cette exécution.
- Le workflow de qualité PHP sur `main` n'a pas de réussite récente démontrée. Les trois jobs du run `43639678638` sont en échec sans étapes exploitables ; les logs sont indisponibles. Ce résultat ne démontre pas une erreur de syntaxe PHP.
- Les anciens runs PR `43769476946` et `43769476949` sont également en échec, mais précèdent la résolution du blocage de démarrage et ne peuvent pas être relancés car GitHub refuse les reprises de runs créés depuis plus d'un mois.

### Analyse P2
- La PR contient le tableau de bord apprenant, la page de cours stylée sur le DOM natif, la barre de navigation mobile, le module `aria_repair` porté depuis Épure, les scénarios PHPUnit et les fixtures/scénarios Playwright apprenant.
- Les scénarios prévus couvrent `topics`, `weeks`, `singleactivity`, sections à disponibilité conditionnelle, visibilité des activités et reflow aux largeurs 320/390/768/1280 CSS px.
- La documentation indique explicitement que ces scénarios ne sont pas validés tant que la CI sur la tête courante n'a pas réussi.
- P2.3 (notifications natives) n'est pas intégrée. Les formats additionnels présents dans les dépôts clients restent à inventorier et à tester.
- L'accessibilité clavier complète, les lecteurs d'écran et les essais sur appareils réels ne sont pas démontrés par les seuls résultats axe-core.

### Actions de reprise
1. Déclencher une nouvelle CI sur la tête exacte de la PR, afin de remplacer les anciens résultats sans logs.
2. Corriger les erreurs réelles de la CI de la PR, sans interpréter les échecs anciens comme des erreurs de code.
3. Resynchroniser la branche avec `main` et contrôler à nouveau la comparaison.
4. Analyser les rapports axe-core et les artefacts Playwright sur les quatre plateformes de référence.
5. Compléter P2.3 et les tests des formats supplémentaires avant de déclarer P2 terminée.
6. Maintenir la PR en brouillon et ne pas fusionner sans validation explicite.



## 28 décembre 2026 — Sélecteur ARIA et synchronisation de la Chronologie React (Moodle 5.3)

- **Diagnostic confirmé par le journal CI** : l'assertion de `verifyNavigationAndUserMenu()` échoue sur le tableau de bord apprenant avec un tableau vide (`[]`). Dans la boucle Playwright, cette assertion était appelée avant `waitForMoodle53TimelineReady()` : le test inspectait donc les filtres avant de garantir le montage React et le chargement de leurs libellés accessibles.
- **Cause complémentaire** : le sélecteur repris d'Épure, `.block_timeline .dropdown-toggle`, couvre les rendus natifs Mustache des versions précédentes, mais le composant React Moodle 5.3 expose sa région sous `[data-region="timeline"]`. Le sélecteur historique ne suffit donc pas pour cette génération.
- **Corrections** :
  1. déplacer l'attente `waitForMoodle53TimelineReady()` avant les assertions du tableau de bord apprenant Moodle 5.3 ;
  2. conserver le sélecteur historique et ajouter `[data-region="timeline"] .dropdown-toggle` dans `amd/src/aria_repair.js` ;
  3. étendre les assertions Playwright pour reconnaître les deux structures, exiger les deux filtres et vérifier leur description `projectn-note-updates`.
- **Référence Épure** : son scénario Behat vérifie le tableau de bord apprenant, mais ne force pas l'ajout du bloc Chronologie. Son historique de compatibilité Moodle 5.3 documente déjà l'attente des libellés React asynchrones. Project N reprend ce principe et l'applique avant les assertions, puis adapte le sélecteur à la région React.
- **Validation** : attendre la CI déclenchée par les commits de correction. Ne pas considérer le défaut comme clos avant la réussite des quatre environnements de référence et de leurs audits axe-core.


## 28 décembre 2026 — P2.3 : annonce accessible des notifications natives

- **État de départ vérifié** : `main` était au commit `9b3fbde62f5a4b7f12d7c20031e33b48d7bd5eb5`, après fusion de la PR #9. La PR #8 (classement par capacités effectives) était déjà fusionnée. La branche historique `feature/p2.3-native-notifications-v2` et les notes qui annonçaient un compteur intégré ne correspondaient pas à une fonctionnalité présente dans le code fusionné.
- **Décision fonctionnelle** : ne pas ajouter de compteur, de synthèse ou de liste de notifications propre à Project N. La cloche, les préférences, le comptage et les pages de consultation restent ceux de Moodle/Boost. Le travail P2.3 porte sur leur accessibilité, sans réimplémenter le métier.
- **Correction après revue** : Boost fournit déjà un conteneur `.toast-wrapper` présent dans ses gabarits et doté de `aria-live="polite"`. Le thème ne doit pas créer une deuxième région ni recopier les annonces.
- **Retrait** : les fonctions `statusRegion`, `announce` et `statusMessages`, l'identifiant `#projectn-status-repair` et leurs équivalents compilés ont été supprimés du module Project N.
- **Test corrigé** : Playwright ne fabrique plus un wrapper artificiel. Il vérifie le conteneur natif Boost et l'absence d'une région de notification parallèle.
- **Branche de travail** : `fix/announce-native-notifications-accessibly`. Les commits et l'état de la CI doivent être relus sur GitHub avant de considérer P2.3 validée.
- **Limite** : ce test vérifie le contrat DOM/ARIA du toast et son annonce par le thème ; il ne remplace pas une vérification manuelle avec lecteur d'écran. Ne pas fusionner avant CI verte sur Moodle 4.5/5.3 et Iomad 4.5/5.2.
- **Prochaine action** : contrôler les runs qualité et matrice de cette branche, corriger tout échec, puis compléter la validation manuelle et les formats additionnels des forks clients.


## 28 décembre 2026 — P2.4 : action suivante dans les états vides

- **Constat :** les templates apprenant et formateur affichent déjà un état vide, mais le lien « Voir tous les cours » restait dans l'en-tête du bloc. L'action suivante n'était donc pas regroupée avec le message d'absence de contenu.
- **Correction ciblée :** le lien natif `/my/courses.php` est déplacé sous le texte de l'état vide dans les deux templates ; il reste dans l'en-tête lorsque des cours sont affichés.
- **Accessibilité :** le lien conserve un libellé explicite visible, une cible tactile d'au moins 44 CSS px via le style partagé, et un ordre DOM cohérent avec le message. Aucun état n'est annoncé artificiellement comme dynamique.
- **Tests :** ajout d'un test PHPUnit qui rend les deux templates sans cours et vérifie que le lien est présent dans l'état vide et absent de l'en-tête. L'exécution du test et la matrice navigateur restent à confirmer par la CI de la branche.
- **Branche :** `feature/p2.4-empty-state-actions`. Pas de fusion avant réussite des jobs qualité et des quatre environnements de référence.


## 28 décembre 2026 — P2.4 : renforcer le test de placement des actions d’état vide

Après fusion de la PR #11 (commit `083fa699d0c4780021447e68afa7d1277a255162`), la revue du test `learner_dashboard_test` a montré que les assertions vérifiaient la présence du lien, mais pas sa position dans le DOM. Une régression pourrait donc déplacer le lien hors de l’état vide tout en laissant le test vert.

La suite ajoute une vérification DOM pour les deux vues : action unique dans le conteneur d’état vide, après le texte explicatif, avec l’URL et le libellé attendus, et aucun doublon dans l’en-tête. Cette tranche ne modifie ni le comportement Moodle, ni les chaînes de langue.


## 28 décembre 2026 — corrections après revue des parcours

- **Navigation globale** : le hook exécuté avant le rendu du corps plaçait la navigation avant la barre fixe Boost. Le hook ne gère plus que les réparations ARIA ; `core_renderer::full_header()` insère maintenant la navigation après le header Boost. La CI vérifie le non-chevauchement aux largeurs desktop de 768 et 1280 CSS px.
- **Notifications** : suppression du relais d'annonce Project N et du test qui créait son propre `.toast-wrapper`. Boost fournit déjà une région native `aria-live="polite"` ; le test vérifie ce conteneur sans le remplacer.
- **État vide formateur** : la vue n'est rendue que si des cours enseignés existent. Suppression de son état vide inatteignable, de ses chaînes et de ses données ; PHPUnit vérifie le rendu formateur avec un cours enseigné réel.
- **État vide apprenant** : le test DOM renforcé ne porte plus que sur le parcours apprenant réellement rendu sans cours.
- **Nom du projet** : uniformisation des templates et documents de présentation sur le nom « Project N ».


## Reprise du 28 décembre 2026 — audit axe-core du format singleactivity

- **Branche / SHA de départ :** `test/p2.2-singleactivity-axe`, créée depuis `main` après la fusion de la PR #12 (commit `acbb776b71d4e565ca1e39438a349492acabed2b`).
- **Travail réalisé :** extension de `tests/ci/axe-audit.cjs` pour ouvrir, avec le compte apprenant non privilégié, un cours natif au format `singleactivity`. Le test vérifie la redirection vers l'activité Page configurée et le contenu attendu, puis applique axe-core et les contrôles de navigation aux largeurs 320, 390, 768 et 1280 CSS px.
- **Référence Épure :** relecture de `amd/src/aria_repair.js` et de `tests/a11y_test.php`. Aucun correctif ARIA supplémentaire n'est nécessaire pour cette évolution : elle étend la couverture d'audit sans ajouter de sémantique ou d'interaction parallèle.
- **Références Moodle/Iomad :** branches de référence à jour vérifiées avant modification : Moodle 4.5 `6c9700dc14937fc483502983acebc1ad86157d3e`, Moodle 5.3 `e1db652ad257c0343e3fbb2c16c70629f91a551c`, Iomad 4.5 `9ac82375f9a1b162004205f7168feca2140a5ca2`, Iomad 5.2 `56bb4ce344e8bdb3f8a906084edd901d497628e6`. Le test conserve le contrat natif déjà documenté : le format redirige vers son activité principale.
- **Fichiers modifiés :** `tests/ci/axe-audit.cjs`, `docs/P2-ESPACE-APPRENANT.md`.
- **Commits :** `ad19b4d0549c70e03586ba496c75f62949457b39` (test navigateur) ; `e60a54b0e2a7e7fbd0f0c4d3b25128690bfccc00` (documentation P2.2).
- **Tests lancés :** aucun test local n'a été exécuté dans cette session ; la CI de la PR doit fournir la validation réelle sur les quatre plateformes.
- **Anomalies restantes :** résultat axe-core et stabilité du parcours singleactivity à confirmer sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Les essais manuels clavier, TalkBack/NVDA et appareils réels restent requis.
- **Prochaine action :** ouvrir une PR, suivre tous les jobs sur le SHA final, corriger tout échec avant fusion. Ne pas fusionner sans autorisation explicite.


## 19. Réorientation P2.2 — pages d’activités dans les cours standards — 28 décembre 2026

À la suite de la revue fonctionnelle, le format `singleactivity` n'est plus un axe prioritaire : il ne représente pas un cours ordinaire puisqu'il affiche une activité unique et redirige directement vers celle-ci.

La PR #14 est réorientée pour auditer une page de module native ouverte depuis le cours apprenant standard `topics`. Le scénario Playwright ouvre le cours, repère dans `.course-content` le lien vers la ressource Page visible, suit ce lien natif, vérifie l'URL `/mod/page/view.php` et le contenu attendu, puis exécute axe-core et les contrôles responsive aux largeurs 320, 390, 768 et 1280 CSS px. L'ancienne entrée d'audit `singleactivity` est retirée.

Cette première tranche teste le gabarit de consultation d'un module dans un cours courant ; elle ne prétend pas couvrir les interactions spécifiques d'un Devoir, d'un Forum ou d'un Test. Ces modules devront être ajoutés progressivement, avec des fixtures natives, en prenant comme référence la couverture Behat d'Épure. Ne pas créer de mécanisme d'activité parallèle ni de correctif ARIA générique avant diagnostic DOM.

**Validation :** les modifications de cette réorientation doivent être exécutées par la CI sur Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2. Aucun résultat n'est considéré comme validé avant les jobs terminés sur le SHA final. PR #14 reste ouverte et ne doit pas être fusionnée sans autorisation explicite.


## 28 décembre 2026 — audit des pages d'activité : landmark natif Boost

La première matrice de la PR #14 a bien atteint les pages d'activité sur Moodle 4.5, Moodle 5.3 et Iomad 5.2. L'audit axe-core a remonté la règle `region` sur `#region-main > h2` à 320, 390, 768 et 1280 CSS px ; Moodle 4.5 signale également `.activity-header`. Les rapports JSON et captures ont été récupérés. PHPUnit passe sur Moodle 4.5 (15 tests, 66 assertions) ; les jobs qualité sont verts. Les jobs axe des trois plateformes échouent uniquement sur cette règle dans les rapports examinés.

Le diagnostic du template natif Boost `theme/boost/templates/columns2.mustache` de Moodle 4.5, ainsi que du fork Iomad 4.5, confirme que `#region-main` est un `div` sans rôle `main` ni nom de région. Project N hérite de ce layout ; son renderer ne remplace pas la structure de page. La règle est donc ajoutée à `getPlatformCoreExclusion()` pour la seule page d'activité et uniquement lorsque les cibles sont `#region-main > h2` et/ou `.activity-header`. Le défaut reste comptabilisé dans `platformCoreExclusions`, pas effacé du rapport.

**Suite :** attendre la fin du job Iomad 4.5, puis vérifier la nouvelle CI déclenchée par le classement ciblé. Ne pas ajouter un rôle ARIA générique au thème : Épure ne répare pas ce landmark et aucun contrat commun à tous les layouts n'a encore été démontré. Garder la PR #14 ouverte jusqu'à réussite de la matrice et revue finale ; aucune autorisation de fusion n'a été donnée.


## 28 décembre 2026 — suppression complète du parcours singleactivity de la CI courante

La revue de la réorientation a révélé que le parcours `singleactivity` avait été retiré de `axe-audit.cjs`, mais subsistait dans deux autres fichiers :
- `tests/ci/prepare-learner.php` créait encore un cours activité unique, inscrivait l'apprenant et exportait `LEARNER_SINGLEACTIVITY_COURSE_ID` ;
- `tests/ci/learner-course-check.cjs` exigeait cette variable et testait la redirection vers la ressource Page.

Ces éléments ont été retirés. Les tests apprenant courants vérifient maintenant les cours standards `topics` et `weeks`, les activités visibles/masquées, les conditions de disponibilité et l'ouverture d'une Page native depuis le cours `topics`. Les mentions de `singleactivity` dans les anciennes sections de ce document restent un historique de la tranche précédente, pas un état courant.

**À vérifier dans la CI :** absence de référence active à `LEARNER_SINGLEACTIVITY_COURSE_ID`, exécution de la préparation des fixtures, du contrôle Playwright apprenant et de l'audit axe-core sur les quatre plateformes. Aucun test local n'est revendiqué pour ces modifications.


## Reprise du 28 décembre 2026 — extension des pages d'activités

- **Branche / SHA de départ :** `main` après fusion de la PR #14, commit `2492804d6755b285ad2aa85879f3a30a9303f1bc`.
- **Branche de travail :** `test/p2.2-assignment-forum-quiz`.
- **Travail réalisé :** ajout de fixtures natives Devoir, Forum et Test au cours apprenant standard ; transmission des identifiants de modules à la CI ; ajout de leurs pages de consultation à l'audit Playwright/axe-core.
- **Fichiers modifiés :** `tests/ci/prepare-learner.php`, `tests/ci/axe-audit.cjs`, `docs/P2-ESPACE-APPRENANT.md`.
- **Référence Épure consultée :** `amd/src/aria_repair.js`, `tests/activity_page_test.php` et `tests/behat/accessibility.feature`. Les tests Épure confirment l'intérêt de vérifier les pages de modules depuis les cours usuels et de conserver les comportements natifs ; aucun correctif ARIA d'Épure n'a été recopié sans défaut démontré.
- **Tests lancés :** les précédentes exécutions ont confirmé la syntaxe PHP et les tests PHPUnit, mais ont échoué pendant la préparation des activités ; Playwright et axe-core n'ont donc pas été exécutés. La nouvelle CI doit valider la correction par générateurs natifs sur Moodle 4.5/5.3 et Iomad 4.5/5.2.
- **Anomalies / limites :** les parcours de dépôt Devoir, création/réponse Forum et tentative Test ne sont pas encore simulés ; cette tranche couvre leurs pages natives de consultation. Les modules doivent être présents et activés dans les quatre plateformes de référence.
- **Prochaine action :** ouvrir la PR, suivre tous les jobs sur le SHA exact, corriger les défauts de fixture ou d'audit, puis seulement annoncer la validation. Ne pas fusionner sans autorisation explicite.


## 29 décembre 2026 — PR #15 : alignement des fixtures sur Épure

- **PR :** [#15 — Auditer les pages natives Devoir, Forum et Test](https://github.com/ericfalcon/moodle-theme-project-n/pull/15), branche `test/p2.2-assignment-forum-quiz`.
- **Diagnostic CI initial :** PHPUnit réussissait sur les quatre plateformes, mais l'étape `prepare-learner.php` échouait sur les quatre avec une erreur d'écriture en base. Playwright et axe-core n'étaient donc pas exécutés.
- **Référence Épure :** `tests/behat/preaudit.feature` crée Devoir, Forum et Test avec les fixtures natives Behat et des tables minimales. Épure audite ensuite les pages natives apprenant et enseignant ; les interactions (tentative de quiz, discussion, édition du dépôt et correction) sont préparées séparément.
- **Correction appliquée :** suppression des longues configurations manuelles des trois modules dans `prepare-learner.php`. Les fixtures ne transmettent plus que le nom et laissent les formulaires natifs Moodle compléter les paramètres par défaut. Les contrôles d'existence des modules, la récupération des cmid et l'export vers Playwright sont conservés.
- **Limite du diagnostic :** le log initial ne fournit pas la requête SQL ni le nom du champ fautif. Ne pas attribuer l'échec à un paramètre précis sans nouveau résultat probant.
- **Commit de correction :** `0c544aa5ca996b1bfb1b771cac74db114cf1688c`.
- **Suite immédiate :** attendre la nouvelle matrice CI sur Moodle 4.5/5.3 et Iomad 4.5/5.2. Vérifier que la préparation termine avant d'interpréter les résultats Playwright/axe-core. PR non fusionnée ; aucune autorisation de fusion donnée.


### 29 décembre 2026 — correction de l'identification du Forum

La CI du commit précédent a validé la création des activités avec les générateurs Moodle et les tests PHPUnit (15 tests, 66 assertions), puis a échoué dans Playwright sur la page Forum sur les quatre plateformes. L'analyse de la capture et de la fixture a montré que la recherche idempotente réutilisait le premier forum du cours — potentiellement le forum d'annonces créé par Moodle — au lieu du forum nommé « Learner forum validation ». La recherche réutilise maintenant uniquement une instance portant le nom exact attendu. Nouvelle CI requise ; ne pas considérer la PR comme validée avant son achèvement.


## 29 décembre 2026 — diagnostic des échecs axe-core de la PR #15

- **SHA diagnostiqué :** `f8b3f6080cd494ef23e8899c2aaf1afb5c85efb1`.
- **Moodle 5.3 :** le log montre que `#jump-to-activity` est un `select.urlselect`. Le sélecteur repris d'Épure, `.urlselect select`, ne correspond pas à cette structure où la classe est portée par le contrôle lui-même. Project N prend désormais en charge les deux structures dans `amd/src/aria_repair.js` et `amd/build/aria_repair.min.js`. Playwright attend l'ajout de `aria-describedby` lorsqu'un sélecteur natif concerné est présent, puis vérifie la description attendue.
- **Moodle/Iomad 4.5 et Iomad 5.2 :** les 12 occurrences de `region` proviennent des pages natives Devoir, Forum et Test (trois pages × quatre largeurs), avec les seuls nœuds `#region-main > h2` et `.activity-header`. L'exclusion ciblée existante de la ressource Page est étendue aux trois pages ; les occurrences demeurent visibles dans `platformCoreExclusions` et ne sont pas comptées comme des corrections du défaut.
- **Portée du diagnostic :** Moodle 5.3 s'arrêtait avant axe-core sur cette vérification ARIA ; les défauts `region` y seront donc confirmés ou infirmés après correction.
- **Dette amont :** le landmark absent du layout natif Boost doit faire l'objet d'un signalement Moodle Tracker, après vérification de son périmètre sur les layouts concernés. Aucun ticket n'est déclaré créé à ce stade.
- **Fichiers corrigés :** `amd/src/aria_repair.js`, `amd/build/aria_repair.min.js`, `tests/ci/axe-audit.cjs`, `docs/P2-ESPACE-APPRENANT.md` et ce document.
- **Validation :** nouvelle CI requise sur les quatre plateformes. Ne pas fusionner avant réussite des jobs requis et revue finale ; aucune autorisation de fusion n'a été donnée.


## 29 décembre 2026 — stabilisation des infobulles pendant l'audit axe-core

Le run `52508949260` sur le SHA `75d2052b2ce313dfacaba4c19bbadebf1ab113fb` a terminé les contrôles de préparation, PHPUnit et les parcours Playwright. Moodle 4.5, Iomad 4.5 et Iomad 5.2 ont terminé avec succès ; Moodle 5.3 a échoué dans `auditPage()` avant l'appel à axe-core. La trace désigne l'attente de disparition de `.tooltip` (et non l'assertion ARIA du sélecteur `urlselect`).

Le test ne doit pas exiger la destruction immédiate du nœud DOM Bootstrap : les versions Bootstrap 4 et 5 peuvent conserver un tooltip masqué après `hide()`. La correction ferme explicitement les instances initialisées (API Bootstrap 5 ou plugin jQuery Bootstrap 4), attend la fin des animations puis vérifie que les infobulles ne sont plus visibles. Les nœuds transitoires masqués sont ensuite retirés du seul contexte navigateur isolé de l'audit. Les contrôles ARIA et les règles axe-core restent inchangés.

**Validation attendue :** nouvelle matrice sur les quatre plateformes. Vérifier que Moodle 5.3 atteint les audits axe-core Devoir, Forum et Test, puis examiner toutes les violations et exclusions enregistrées. Cette correction de test ne constitue pas encore une validation de l'accessibilité des pages.

## Reprise du 29 décembre 2026 — chantier première impression

- **Branche / base :** `feature/p3-first-impression-pages`, créée depuis `main`.
- **Périmètre prioritaire confirmé :** accueil du site, tableau de bord personnel et Mes cours, car ce sont les premières pages visibles du parcours.
- **Documentation consultée :** `docs/P0-CADRAGE.md`, `docs/P2-ESPACE-APPRENANT.md`, `docs/P1-NAVIGATION-GLOBALE.md` et `ROADMAP.md`.
- **Fichiers modifiés :** `scss/projectn.scss` (première couche visuelle ciblée) ; nouveau document `docs/P3-PREMIERE-IMPRESSION.md`.
- **Vérification du DOM Moodle :** sur Moodle 5.3, `public/index.php` définit le layout `frontpage` et le type `site-index`. `public/my/courses.php` définit le layout `mycourses`, ajoute la classe de corps `page-mycourses`, mais utilise le type `my-index` comme le tableau de bord. Le CSS de Mes cours est donc ciblé par `body.page-mycourses`.
- **Limite :** la première couche CSS est committée mais n'a pas encore été testée visuellement ni validée par la CI sur les quatre plateformes. Les sélecteurs de cours doivent être confrontés au DOM réel de chaque environnement.
- **Prochaine action :** poursuivre la composition visuelle des trois pages, puis exécuter la CI complète et inspecter les rendus responsive/accessibilité. Ne pas fusionner sans autorisation.


## Deuxième tranche P3 — 29 décembre 2026

- **Branche :** `feature/p3-first-impression-pages`, PR #17 ; modifications regroupées dans un seul commit avant le déclenchement de la CI.
- **Navigation principale :** quatre destinations explicites et distinctes — Accueil, Tableau de bord, Mes cours, Calendrier. Le profil reste dans le menu utilisateur natif. L'état `aria-current="page"` distingue désormais Accueil de Tableau de bord.
- **Accueil :** ajout d'un panneau d'orientation sans titre redondant ; les personnes connectées disposent de raccourcis vers Mes cours et le tableau de bord, les visiteurs vers la connexion et le catalogue natif.
- **Mes cours :** ajout d'un texte d'orientation et d'un retour au tableau de bord ; recherche, filtres, tris et liste restent natifs.
- **Tableau de bord :** suppression du second lien redondant vers le même cours dans chaque carte ; le titre est le lien principal, les actions de gestion formateur restent séparées et conditionnées par les capacités Moodle/Iomad.
- **Tests :** PHPUnit de la navigation renforcé (destinations, URL d'accueil `/` et `/index.php`, état courant de chaque page) ; Playwright vérifie les quatre destinations, leur ordre, l'état courant, la présence des panneaux et du tableau de bord pour les comptes administrateur et apprenant.
- **Présentation :** styles communs des panneaux, cibles tactiles de 44 px, adaptations mobiles, couleurs sémantiques et respect des variables du thème. Pas de dépendance distante.
- **À vérifier après CI :** captures et DOM réels Moodle 4.5/5.3 et Iomad 4.5/5.2 ; mode sombre, zoom 200 %, navigation clavier et lecteurs d'écran. Aucune refonte n'est déclarée terminée avant cette revue.


La revue de code a aussi mis en évidence que Moodle 5.3 utilise `pagetype=my-index` à la fois pour `/my/` et `/my/courses.php`. `learner_dashboard::applies()` est donc maintenant restreint aux URL natives du tableau de bord (`/my/` et `/my/index.php`). Un test PHPUnit vérifie explicitement que la page Mes cours ne reçoit pas la présentation du tableau de bord ; Playwright vérifie également cette séparation. La correction est portée par le commit `ec542aba63209fe1c734b795a0e5a780336fa058`.


## Compléments de robustesse P3 — 29 décembre 2026

- La page `my/courses.php` partage le `pagetype=my-index` du tableau de bord. `learner_dashboard::applies()` est restreint aux URL `/my/` et `/my/index.php` ; un test PHPUnit et un contrôle Playwright empêchent l'injection du tableau de bord dans Mes cours.
- Le module `theme_projectn/aria_repair` répare, uniquement sur `body.page-mycourses`, les défauts ARIA observés dans les gabarits natifs : rôle des onglets, sémantique de la liste de cartes, nom des barres de progression, rôle des images avec texte alternatif et correspondance entre nom accessible et libellé visible des filtres. Source AMD et build sont alignés.
- `tests/ci/prepare-learner.php` active l'accueil natif du site et fixe la préférence d'accueil des comptes de test sur `HOMEPAGE_SITE`, afin que Moodle 5.3+ ne redirige pas artificiellement les audits vers `/my/` lorsque My home est désactivé.
- La classe `page-mycourses` a été vérifiée dans les sources des quatre plateformes de référence : Moodle 4.5/5.3 et Iomad 4.5/5.2.

- Le correctif des sélecteurs de changement de contexte couvre les deux formes DOM : `.singleselect select` et `select.singleselect`, ainsi que `.urlselect select` et `select.urlselect`. Sur Mes cours, les conteneurs de cartes vides perdent le rôle `list` ; ceux qui contiennent des éléments exposent un `listitem` sur chaque conteneur direct, sans imbrication de `listitem`.


## Suite P3 — 29 décembre 2026

- **CI observée sur le commit** `0b9cd20e02e9918b1d5aa46132003e74138c15d6` : qualité PHP réussie ; Moodle 4.5 et Moodle 5.3 réussis ; Iomad 4.5 et Iomad 5.2 en échec sur l'assertion Playwright des noms accessibles des barres de progression.
- **Diagnostic :** l'échec se produit avant axe-core. Le test interrogeait les barres immédiatement après `DOMContentLoaded`, alors que la réparation ARIA est chargée par AMD et peut s'exécuter ensuite. Le contrôle a été rendu asynchrone et attend jusqu'à 10 secondes que les barres présentes aient un nom accessible ; si la réparation ne se produit pas, le test échoue toujours.
- **Tableau de bord :** ajout d'un lien d'action explicite « Accéder au cours » sur chaque carte apprenant et formateur. Son nom accessible inclut le titre du cours ; les raccourcis formateur (participants, notes, paramètres) restent des actions séparées.
- **Commits ajoutés après la CI :** `f6cbc8efbaff40dff059803edaa058bff3f9556b` (attente de la réparation ARIA) et `6de89d7b1b5bfc44351e90f4e5e4d359e59c299f` (actions d'accès aux cours).
- **État :** corrections regroupées sur `feature/p3-first-impression-pages`, PR #17 toujours en brouillon. Ne pas déclencher une nouvelle CI avant d'avoir terminé le lot de code et sa revue préalable ; ne pas fusionner sans autorisation.


## 2026-12-29 — P3 : correction des filtres du tableau de bord

- Exploitation des rapports axe-core Moodle 5.3 : les trois filtres natifs de `block_myoverview` (Regroupement, Tri, Affichage) présentaient un nom accessible générique qui n'incluait pas le texte visible.
- Suppression de l'exclusion de dette Moodle 5.3 pour `label-content-name-mismatch` sur ces contrôles.
- Ajout d'une réparation ARIA ciblée dans `amd/src/aria_repair.js` et son build AMD : le texte visible est inclus dans `aria-label`, sans modifier le comportement du bloc.
- Ajout d'une assertion Playwright sur les tableaux de bord administrateur et apprenant.
- Les rapports CI précédents ne montrent aucune violation bloquante sur Accueil, Tableau de bord ou Mes cours. Les exclusions restantes concernent des anomalies de templates Moodle/Iomad hors du périmètre de ces trois pages.


## 2026-12-29 — P3 : revue des rapports et préparation des captures visuelles

- **Branche / SHA de départ :** `feature/p3-first-impression-pages` / `0f17f55d6002dcca3d320c115b9ba018ed9b959c`.
- **CI vérifiée :** qualité PHP 8.1/8.2/8.3 réussie ; Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2 réussis. Runs : [qualité](https://github.com/ericfalcon/moodle-theme-project-n/actions/runs/52548138776) et [plateformes/accessibilité](https://github.com/ericfalcon/moodle-theme-project-n/actions/runs/52548138754).
- **Rapports axe-core :** aucune violation bloquante sur Accueil, Tableau de bord et Mes cours. Sur les tableaux de bord Iomad 4.5/5.2, une violation mineure `aria-allowed-role` touche le champ d'autocomplétion de l'administration des entreprises ; le rapport la classe en dette native Iomad, hors thème.
- **Limite de preuve :** les rapports JSON actuels ne permettent pas de juger la composition visuelle. Les captures n'étaient produites qu'en cas de violation.
- **Code ajouté dans cette reprise :** génération de captures de revue sur les trois pages, vues administrateur et apprenant, aux largeurs 390 et 1280 CSS px ; captures supplémentaires en mode sombre sur Moodle 5.3 avec vérification du token de surface.
- **Fichiers concernés :** `tests/ci/axe-audit.cjs`, `docs/P3-PREMIERE-IMPRESSION.md`, `ROADMAP.md`.
- **Tests :** validation syntaxique JavaScript effectuée avant écriture ; nouvelle CI à suivre sur le dernier SHA après regroupement des mises à jour.
- **À ne pas confondre :** le mode sombre automatisé force temporairement le mécanisme natif `data-bs-theme="dark"` pour contrôler les tokens et capturer le rendu ; il ne valide pas le parcours manuel du sélecteur de thème.
- **État :** PR #17 reste en brouillon. Aucune fusion dans `main`.


## 2026-12-29 — P3 : première revue visuelle et correction de l'état vide

- **Branche :** `feature/p3-first-impression-pages`.
- **CI de référence :** commit `e676aa299e4886861e6f3831c6864c8d128ede38`, qualité PHP et matrice Moodle 4.5/5.3 + Iomad 4.5/5.2 réussies. Les captures sont récupérées depuis les artefacts du run `52559437295`.
- **Revue effectuée :** captures Moodle 5.3 des trois pages, profils administrateur/apprenant, 390 et 1280 px, clair/sombre. Les vues montrent une navigation mobile cohérente, un accueil lisible, une répétition de l'état vide sur le tableau de bord sans cours et des destinations dupliquées entre la navigation Boost desktop et la navigation Project N.
- **Correction de capture :** le script neutralise maintenant le focus résiduel du menu utilisateur et ferme les infobulles avant capture. Les captures 390 px utilisent le viewport réel afin que la barre fixe reste au bas de l'image ; les captures 1280 px restent en pleine page.
- **Correction de présentation :** `core_renderer::full_header()` ne produit plus le panneau vide Project N lorsqu'aucun cours apprenant ou formateur n'est présent. Le bloc natif `block_myoverview` conserve seul son message d'état vide.
- **Tests ajustés :** Playwright accepte l'absence du panneau Project N uniquement si le bloc natif `block_myoverview` est visible et qu'aucun panneau vide personnalisé redondant n'est rendu. Les contrôles des filtres natifs restent inchangés.
- **Commits :** `d9d4004` (captures au repos et viewport mobile), `4c5d538` (état vide unique), `73c0851` (assertion Playwright), `35c0122` (documentation P3).
- **À vérifier :** la CI doit être suivie sur le SHA le plus récent ; les captures régénérées doivent confirmer que l'état vide administrateur n'apparaît plus en double. La navigation desktop et la complémentarité des cartes rapides avec le bloc natif restent à étudier.
- **État :** PR #17 reste ouverte, en brouillon et non fusionnée. Aucune fusion dans `main`.


## 29 décembre 2026 — PR #17 : correction de la redondance du tableau de bord

- **Constat visuel :** les captures review-learner-dashboard-390-light.png et review-learner-dashboard-1280-light.png du run 52585714541 montrent les mêmes cours dans les cartes Project N et dans le bloc natif block_myoverview.
- **Décision :** conserver la liste apprenant dans le bloc natif Moodle, avec ses filtres, tris et préférences ; ne plus injecter de seconde liste Project N pour les cours suivis.
- **Cours enseignés :** conserver les cartes Project N lorsqu'elles apportent des raccourcis de gestion (participants, notes, paramètres) contrôlés par les capacités Moodle/Iomad.
- **Liens :** le titre reste l'unique lien d'accès au cours ; le second lien « Accéder au cours » est retiré des cartes formateur.
- **Tests modifiés :** Playwright vérifie l'absence de panneau de cours apprenant redondant et l'absence de lien dupliqué vers le cours dans les cartes formateur.
- **Validation :** les changements sont regroupés en un seul commit avant déclenchement de la CI. Ne pas fusionner la PR #17 sans autorisation explicite.


## 29 décembre 2026 — PR #17 : repli apprenant et navigation desktop

- **Tableau de bord :** présence de block_myoverview vérifiée via block_manager après chargement des blocs visibles. Si le bloc est présent, aucune liste apprenant Project N n'est ajoutée ; s'il est absent, le panneau apprenant Project N assure le repli uniquement lorsqu'il existe des inscriptions apprenant. Sans cours apprenant, aucun panneau de repli ni état vide Project N n'est rendu.
- **Liens :** le titre reste l'unique lien d'accès dans les cartes apprenant et formateur.
- **Navigation desktop :** les liens primaires Boost sont masqués à partir de 768 CSS px pour éviter la répétition ; le menu natif complet reste accessible dans son tiroir, dont le bouton d'ouverture est exposé sur tablette et desktop.
- **Tests :** Playwright adapte l'assertion de présence des cartes à la configuration native réelle, vérifie le tiroir Boost et utilise un fixture hors écran pour tester l'annonce live sans modifier le bloc natif.
- **Validation :** CI requise sur la nouvelle tête ; aucune fusion sans autorisation explicite.


Le fallback apprenant est conditionné à la présence d'inscriptions apprenant ; un compte administrateur ou formateur sans inscription apprenant ne reçoit pas de panneau vide artificiel.


## Revue complémentaire PR #17 — 29 décembre 2026

- **Navigation desktop/tablette :** retrait du masquage CSS de `.navbar .primary-navigation` à partir de 768 px. La navigation native Boost doit rester visible : elle peut exposer « Administration du site » et des liens personnalisés propres au client, absents de la navigation de tâches Project N. Le tiroir natif reste disponible selon le comportement normal de Boost, sans forcer son ouverture comme substitut au menu principal.
- **Réparations des filtres :** suppression de la seconde boucle de réparation des filtres Regroupement, Tri et Affichage dans `repairMyCourses()`. `repairOverviewDropdownNames()` devient l'unique implémentation et est appelée dans les cycles d'initialisation et de chargement ; source AMD et build sont alignés.
- **Documentation du repli :** correction de la formulation « avec cours ou état vide ». Le panneau apprenant de repli n'existe que si des inscriptions apprenant sont présentes ; sans cours, aucun panneau Project N n'est rendu.
- **Tests :** suppression de l'assertion qui imposait l'invisibilité de la navigation Boost et l'ouverture de son tiroir à partir de 768 px. Les contrôles natifs du menu utilisateur restent couverts. CI à relancer sur la tête finale ; PR #17 reste non fusionnée.

## 30 décembre 2026 — PR #18 : intégration Behat sur les quatre plateformes

- **CI :** ajout d'un workflow réutilisable fondé sur Moodle Plugin CI, Selenium Chrome et les forks à jour `ericfalcon/moodle` / `ericfalcon/iomad`.
- **Matrice de référence :** Moodle 4.5, Moodle 5.3, Iomad 4.5 et Iomad 5.2.
- **Scénarios :** navigation apprenant et formateur depuis `/my/` vers un cours réellement inscrit/enseigné.
- **Iomad :** le contexte Behat `behat_theme_projectn` crée une entreprise, un département et rattache les utilisateurs de test ; le même pas est un no-op sur Moodle. Aucun code du cœur Iomad/Moodle n'est modifié.
- **Résultat :** run `52642685488` vert : 2 scénarios et 22 étapes réussis dans chacun des quatre environnements ; matrice d'intégration et audit axe-core également verts.
- **Portée :** cette première tranche couvre les parcours de navigation par rôle. Les scénarios Iomad avancés (isolation multi-entreprise, gestionnaire d'entreprise et cours d'entreprise) restent à ajouter séparément.

## 29 décembre 2026 — reprise après fusion de la PR #15 : interactions natives

- **État de départ :** PR #15 fusionnée dans `main` par squash, commit `b988ea1b13bbb3228d56a51a7e170701d33c451a`. La CI de la branche avant fusion était verte sur Moodle 4.5/5.3 et Iomad 4.5/5.2 ; les nouveaux workflows déclenchés sur le commit de fusion étaient encore en cours lors de la reprise.
- **Branche de travail :** `test/p2.2-native-activity-interactions`, créée depuis le commit de fusion.
- **Objectif :** compléter l'audit des pages de consultation Devoir, Forum et Test par les interactions apprenant réelles, sans remplacer les contrôles métier natifs.
- **Fixtures :** le Devoir active la remise de texte en ligne et enregistre directement la soumission ; le Forum reçoit une discussion initiale créée par le générateur natif afin que l'apprenant puisse répondre ; le Test reçoit une question à choix multiple créée par le générateur `core_question` et ajoutée par `quiz_add_quiz_question()`.
- **Parcours Playwright :** nouveau script `tests/ci/learner-activity-interactions.cjs` : dépôt d'un texte de devoir, réponse à une discussion existante, démarrage/réponse/terminaison d'une tentative de Test. Les pages initiales sont contrôlées en responsive à 320, 390, 768 et 1280 CSS px.
- **CI :** ajout du script au workflow réutilisable après le contrôle d'accès au cours apprenant. Il s'exécute dans les quatre jobs de référence qui activent `run_axe`.
- **Fichiers modifiés :** `tests/ci/prepare-learner.php`, `tests/ci/learner-activity-interactions.cjs`, `.github/workflows/platform-test-reusable.yml`, `docs/P2-ESPACE-APPRENANT.md` et ce document.
- **Références techniques :** générateurs natifs Moodle 4.5 consultés dans les forks `ericfalcon/moodle` et `ericfalcon/iomad` : `mod_assign_generator::create_submission()`, `mod_forum_generator::create_discussion()`, `mod_quiz_generator::create_attempt()`, `core_question_generator::create_question()`, et `quiz_add_quiz_question()`. Les variantes Iomad 5.2 consultées sous `public/mod` et `public/question` exposent les mêmes API de génération nécessaires.
- **Tests exécutés :** aucun test local n'est revendiqué. La validation doit provenir de la CI complète sur le SHA final de la branche.
- **Risques à contrôler en CI :** activation du plugin de remise de texte en ligne, disponibilité de l'éditeur Atto/TinyMCE, libellés accessibles des actions natives, confirmation de fin de tentative et stabilité des sélecteurs sur les quatre plateformes. Corriger les échecs à partir des traces réelles ; ne pas ajouter d'exclusions axe-core pour faire passer les interactions.
- **PR :** [#16 — Tester les interactions natives Devoir, Forum et Test](https://github.com/ericfalcon/moodle-theme-project-n/pull/16), ouverte en brouillon pour déclencher la CI et conserver le périmètre en revue.
- **CI initiale de la PR :** syntaxe PHP 8.1/8.2/8.3 réussie ; quatre jobs de plateforme en cours lors de la dernière vérification. Le SHA a ensuite été complété par un ajustement du lien de démarrage de tentative ; seule la CI du SHA final fera foi.
- **État :** PR #16 en brouillon, non fusionnée. Ne pas fusionner sans autorisation explicite.

**Correctifs du 30 décembre 2026 :** l'autoloader Composer est chargé explicitement avant les générateurs utilisés par le script CLI ; le diagnostic responsive identifie les nœuds DOM et leurs ancêtres ; il exclut uniquement les tiroirs Boost fermés ou entièrement hors écran ; tout tiroir ouvert et visible reste contrôlé, sans relâcher l'assertion ; le fil d'Ariane natif reçoit une correction responsive ciblée (marges horizontales nulles, retour à la ligne). La PR doit être revalidée après réintégration sur la tête courante de main.
