# P3 — Espace formateur

> Première tranche de réalisation. Les accès restent ceux de Moodle/Iomad ; Project N n'ajoute ni rôle, ni permission, ni workflow pédagogique.

## 1. Objectif

Améliorer l'accès aux opérations courantes d'un cours depuis le tableau de bord, en particulier sur smartphone, sans construire une interface de gestion concurrente à Moodle.

Le tableau de bord présente les cours pour lesquels l'utilisateur dispose effectivement de capacités d'enseignement. Chaque carte peut proposer des raccourcis vers les pages natives du cours.

## 2. Raccourcis de cours

Les raccourcis sont construits dans le contexte du cours à partir des API natives `course_get_user_navigation_options()` et `course_get_user_administration_options()`. Ces fonctions encapsulent les capacités effectives et les conditions propres à Moodle ; Project N ne duplique pas leurs règles.

| Action | Destination native | Capacité requise |
|---|---|---|
| Participants | `/user/index.php?id={courseid}` | `course_get_user_navigation_options()` (qui s'appuie sur `course_can_view_participants()`) |
| Notes | `/grade/report/index.php?id={courseid}` | `course_get_user_navigation_options()` ; Moodle redirige vers le rapport natif disponible |
| Paramètres du cours | `/course/edit.php?id={courseid}` | `course_get_user_administration_options()` et son indicateur `update` |

Les contrôles ont été vérifiés dans les sources Moodle 4.5 et 5.3 et Iomad 4.5 et 5.2. Les pages de destination refont leurs propres contrôles d'accès. L'affichage ou l'absence d'un raccourci n'est jamais une mesure de sécurité.

Aucun nom de rôle, archétype ou intitulé Iomad n'est utilisé pour décider de l'affichage d'une action. Deux utilisateurs ayant le même rôle nominal peuvent donc voir des raccourcis différents selon leurs permissions effectives dans le cours.

## 3. Présentation et vocabulaire

- Les cartes utilisent Mustache ; le fournisseur PHP ne fait que préparer les URL et les libellés.
- Les raccourcis sont des liens HTML natifs, utilisables au clavier et au tactile.
- La liste d'actions est identifiée par un groupe accessible et les liens ont une cible tactile minimale de 44 CSS px.
- Le vocabulaire français par défaut reprend les termes génériques de Moodle (« cours », « enseignant », « participants », « notes ») et n'impose pas « parcours », « stagiaire » ou « formateur ».

Le mécanisme de vocabulaire d'Épure a été examiné avant cette évolution. Épure s'appuie sur `tool_customlang` pour écrire les chaînes personnalisées dans le paquet de langue local, tout en conservant un registre propre pour tracer ses réécritures et préserver les modifications de l'administrateur. Project N ne reproduit pas ce moteur spécialisé : les chaînes propres au thème sont déjà personnalisables avec l'outil natif Moodle **Administration du site > Langue > Personnalisation de la langue** (`tool_customlang`). Cela évite de créer une seconde couche de personnalisation.

## 4. Validation

Les tests PHPUnit couvrent :
- un enseignant non éditeur : participants et notes, sans paramètres du cours ;
- un enseignant éditeur : présence du raccourci paramètres uniquement avec `moodle/course:update` ;
- un rôle Iomad de test : présence des participants via la capacité alternative `moodle/course:enrolreview` et du rapport de notes avec `gradereport/grader:view`, sans déduire les droits de son archétype.

La CI prépare désormais un compte enseignant éditeur distinct et vérifie avec Playwright, sur Moodle 4.5/5.3 et Iomad 4.5/5.2, l'affichage du tableau de bord, les trois raccourcis, l'accès aux destinations natives et l'absence de débordement horizontal aux largeurs 320, 390, 768 et 1280 CSS px. La validation CI reste obligatoire avant fusion. Les essais manuels avec des comptes réels, la navigation clavier/lecteur d'écran et les opérations complètes sur smartphone restent à effectuer.

## 5. Suite de P3

1. Auditer les pages natives de participants, notes et paramètres sur smartphone, sans les réimplémenter.
2. Améliorer uniquement les composants ou points d'extension qui présentent un problème responsive ou d'accessibilité démontré.
3. Vérifier les commandes natives de création et de gestion de cours/activités selon les capacités effectives.
4. Compléter les tests de parcours formateur sur les quatre environnements de référence et documenter les validations manuelles.

Aucune progression de cours, liste de participants, note ou action pédagogique n'est copiée dans le tableau de bord Project N.

## 6. Refonte du sélecteur d'activités et de ressources

Le sélecteur est identifié comme un parcours structurant de l'espace formateur. Un audit statique comparatif des générations Moodle/Iomad et une proposition d'architecture ergonomique sont consignés dans [P3-SELECTEUR-ACTIVITE.md](P3-SELECTEUR-ACTIVITE.md). La refonte doit guider le choix par intention pédagogique sans remplacer le catalogue, les API, les formulaires, les capacités ou les extensions natives. La proposition reste à valider par des tests runtime et des retours de formateurs.


### 7. Première entrée vers l'analyse pédagogique

Une première page de rapport natif est en cours de prototypage dans `theme/projectn/analysis.php`. Elle est accessible depuis les actions d'un cours lorsque l'utilisateur dispose de `moodle/course:update`. Elle décrit les activités et ressources visibles, sans consulter les données individuelles des apprenants. Son état de validation et ses limites sont suivis dans [P3-ANALYSE-PEDAGOGIQUE.md](P3-ANALYSE-PEDAGOGIQUE.md).