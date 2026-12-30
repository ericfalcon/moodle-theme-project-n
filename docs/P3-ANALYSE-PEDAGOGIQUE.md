# Project N — Analyse pédagogique native du cours et intégration ABC-LD

**Statut :** décision d'architecture retenue ; spécification fonctionnelle à prototyper et valider sur plateformes installées.

## 1. Décision

L'analyse pédagogique de la structure d'un cours est une fonctionnalité native de Project N. Elle doit rester utilisable lorsque le plugin compagnon `local_abcld` n'est pas installé.

Le plugin `local_abcld` est une extension facultative. Lorsqu'il est installé et que l'utilisateur dispose des capacités requises, il enrichit l'analyse avec les intentions pédagogiques explicitement décrites dans ses storyboards ABC Learning Design.

Project N ne développe donc pas un second moteur de storyboard, de scénarisation, de stockage ou de génération de cours. Le thème conserve en revanche son propre moteur d'analyse structurelle en lecture seule.

## 2. Deux niveaux complémentaires

### 2.1 Analyse native — sans dépendance à un plugin

L'analyse native décrit les éléments observables du cours et de ses sections, notamment :

- nombre et nature des sections, y compris les sections vides ou masquées selon les droits de l'utilisateur ;
- inventaire des activités et ressources accessibles dans le contexte courant ;
- types de modules, noms, descriptions et métadonnées disponibles via les API Moodle ;
- répartition des éléments par section et leur position dans le déroulement du cours ;
- présence d'outils pouvant soutenir des interactions, des productions ou des évaluations, sans en déduire automatiquement leur usage réel ;
- éléments non reconnus, non disponibles ou insuffisamment documentés.

Le rapport peut proposer une lecture indicative selon les six dimensions ABC-LD : Acquisition, Discussion, Investigation, Practice, Collaboration et Production. Les associations s'appuient sur les informations réellement disponibles et doivent rester explicables, révisables et non exclusives.

Une même activité peut contribuer à plusieurs dimensions. Le rapport affiche des nombres et des tendances avec un dénominateur explicite ; il ne force pas une répartition totalisant 100 %.

### 2.2 Analyse enrichie — avec `local_abcld`

Lorsque le plugin est installé et utilisable, Project N peut présenter en complément :

- les storyboards et cartes pédagogiques accessibles ;
- les types ABC-LD et objectifs explicitement déclarés ;
- les durées, modalités et consignes enregistrées dans le scénario ;
- les liens entre cartes et éléments Moodle lorsque le plugin les expose de manière fiable ;
- la comparaison entre le scénario prévu et la structure Moodle réellement observée ;
- les cartes sans activité Moodle associée et les activités Moodle non rattachées à un storyboard.

Le scénario déclaré et la structure réelle restent deux sources distinctes. Une carte ne prouve pas qu'une activité est disponible ou effectivement réalisée ; une activité présente ne prouve pas qu'elle correspond à une intention donnée.

L'intégration doit s'appuyer sur un contrat/API public et documenté du plugin, si disponible ou développé à cette fin. Le thème ne doit pas lire directement les tables internes de `local_abcld`, ni dupliquer ses règles métier. En l'absence de contrat stable, le rapport natif continue de fonctionner et la partie enrichie reste indisponible.

## 3. Vocabulaire des résultats

Chaque information affichée doit relever explicitement de l'un des états suivants :

| État | Sens |
|---|---|
| Observé | Élément effectivement présent dans la structure Moodle accessible |
| Association suggérée | Hypothèse ABC-LD issue de métadonnées ou d'indices documentés |
| Confirmé | Association explicitement validée par le formateur dans un outil qui en assure la persistance |
| Intention déclarée | Intention enregistrée dans un storyboard ABC-LD |
| Écart constaté | Différence descriptive entre storyboard et structure réelle |

Ne jamais présenter une association automatique comme confirmée. Ne jamais présenter une intention déclarée comme une preuve de mise en œuvre.

Dans le rapport natif seul, les associations restent des suggestions tant qu'aucun mécanisme fiable et autorisé ne permet leur confirmation et leur persistance. Le thème ne crée pas de stockage métier parallèle pour conserver ces validations.

## 4. Limites pédagogiques et interprétation

Le type technique d'une activité ne suffit pas à identifier l'expérience d'apprentissage. Un forum peut servir à discuter, enquêter, collaborer ou produire ; un devoir peut servir à s'entraîner, enquêter ou produire. Une page peut être consultée, analysée, utilisée comme support de recherche ou intégrée à une production.

Le rapport :

- décrit une structure observable et propose des pistes de réflexion ;
- affiche « à confirmer » ou « non déterminé » lorsque les indices sont insuffisants ;
- explique les critères et limites des associations suggérées ;
- n'attribue aucune note globale de qualité pédagogique ;
- ne qualifie jamais un cours de mauvais, incomplet ou déséquilibré sur la seule absence d'une dimension ;
- n'impose ni quota, ni séquence, ni répartition idéale des six dimensions ;
- ne prétend pas mesurer l'engagement cognitif réel, l'expérience vécue ou les apprentissages acquis.

La taxonomie révisée de Bloom peut compléter l'analyse des objectifs lorsque ceux-ci sont explicitement renseignés. Aucune correspondance exclusive ne doit être créée entre un type ABC-LD, un niveau cognitif ou un type d'activité Moodle.

## 5. Périmètre des données et permissions

La première version porte sur la structure du cours, les sections, les activités, les ressources et leurs métadonnées accessibles. Elle n'exploite pas les données individuelles des apprenants : notes, tentatives, messages personnels, traces de consultation ou résultats de suivi.

L'analyse utilise les contextes, capacités, API et mécanismes natifs Moodle. Les contrôles d'accès sont appliqués côté serveur ; masquer un lien dans l'interface ne constitue jamais une protection.

Pour Iomad, le rapport est limité au cours et au périmètre d'entreprise auxquels l'utilisateur a accès. Aucune agrégation ni exposition inter-entreprises ne doit être possible.

Les éléments masqués ou indisponibles sont traités selon les droits effectifs de l'utilisateur. Le rapport ne révèle pas à un formateur des informations auxquelles il n'a pas accès dans l'interface Moodle native.

## 6. Présentation et expérience utilisateur

Le rapport est accessible depuis l'espace formateur et le contexte du cours, sous un intitulé explicite tel que « Analyse pédagogique ».

Il présente progressivement :

1. une synthèse descriptive de la structure ;
2. une lecture indicative des six dimensions ABC-LD ;
3. le détail par section et les éléments qui motivent chaque association ;
4. les éléments non classés ou nécessitant une confirmation ;
5. des pistes de réflexion contextualisées, chacune reliée à l'élément Moodle concerné.

Sur smartphone, privilégier les listes et cartes verticales, les libellés complets et les graphiques accompagnés d'une alternative textuelle. Ne pas dépendre de la couleur seule. Les tableaux larges doivent disposer d'un traitement adapté.

L'absence de `local_abcld` ne doit pas dégrader le rapport natif ni afficher une erreur. Si le plugin est détecté, l'interface peut signaler sobrement que des données de storyboard supplémentaires sont disponibles, sous réserve des capacités nécessaires.

## 7. Architecture technique

- Le thème porte l'interface et l'analyse structurelle en lecture seule.
- Les données du cours sont obtenues via les API Moodle adaptées à la génération supportée ; aucune requête SQL directe aux tables métier du cours.
- Le classement est isolé dans une couche de règles versionnée, testable et explicable, indépendante des templates.
- Les modules tiers inconnus restent visibles dans l'inventaire et dans une catégorie « non déterminé » ; ils ne sont pas supprimés du rapport.
- La détection du plugin compagnon est défensive et n'entraîne aucun chargement obligatoire de ses classes.
- L'enrichissement utilise un contrat public du plugin et vérifie les capacités avant toute lecture.
- Le thème ne crée ni tables, ni événements métier, ni workflow de storyboard.
- L'intégration doit fonctionner sur Moodle standard et être testée sur les versions Iomad correspondantes.

## 8. Critères d'acceptation

- Le rapport s'ouvre et présente une analyse utile sans `local_abcld`.
- L'installation, la désinstallation ou l'indisponibilité du plugin ne casse jamais le thème.
- Le rapport distingue les éléments observés des associations suggérées et des intentions déclarées.
- Les associations multiples sont possibles et leurs dénominateurs sont explicites.
- Les éléments inconnus et plugins tiers restent visibles.
- Les sections et activités masquées respectent les capacités effectives.
- Aucun renseignement individuel d'apprenant n'est utilisé dans la première version.
- Les cours Iomad ne révèlent aucune donnée d'une autre entreprise.
- Les liens conduisent aux pages natives et refont les contrôles d'accès Moodle.
- L'interface est utilisable au clavier, au lecteur d'écran, au zoom 200 %, à 320 CSS px et sur smartphone.
- axe-core ne relève aucune violation sur les états couverts ; des tests manuels complètent ce contrôle.

## 9. Plan de validation

Préparer des cours de test comprenant :

- un cours composé uniquement de ressources ;
- un cours où une seule famille d'activités domine ;
- un cours varié avec une activité susceptible de contribuer à plusieurs dimensions ;
- un cours comportant des modules tiers inconnus ;
- des sections et activités masquées ou conditionnelles ;
- un cours avec storyboard ABC-LD et des associations explicites ;
- un storyboard contenant des cartes non générées ou sans `cmid` exploitable ;
- des activités Moodle qui ne figurent dans aucun storyboard ;
- deux cours Iomad rattachés à des entreprises différentes.

Valider le fonctionnement natif sans plugin, puis avec `local_abcld`, sur Moodle 4.5, 5.2 et 5.3 ainsi que Iomad 4.5 et 5.2 lorsque les environnements sont disponibles. Distinguer les versions effectivement testées des objectifs de compatibilité.

Les contrôles incluent PHPUnit, tests navigateur, permissions, isolation Iomad, responsive, clavier, lecteur d'écran et axe-core. Aucun résultat de test ne doit être revendiqué avant exécution sur l'environnement correspondant.

## 10. Articulation avec le sélecteur d'activités

Le sélecteur d'activités utilise ABC-LD comme aide au choix d'un outil. Le rapport pédagogique analyse, lui, la structure du cours après sa conception. Ces deux parcours sont complémentaires, mais ne partagent pas un moteur de classement opaque.

Le sélecteur conserve l'intégralité du catalogue Moodle et les mécanismes natifs. Le rapport conserve l'inventaire complet du cours, y compris les éléments non classés. Les associations pédagogiques restent explicables et non exclusives dans les deux cas.

Le plugin `local_abcld` demeure le propriétaire du storyboard et de la génération du cours ; Project N fournit le rapport structurel autonome et, lorsque le contrat du plugin le permet, une comparaison avec les intentions déclarées.


## 11. Première tranche de prototype

La branche `feature/native-pedagogical-analysis` introduit une première tranche du rapport natif :

- classe dédiée `pedagogical_analysis`, séparée des templates ;
- lecture en lecture seule de la structure accessible via `get_fast_modinfo()` ;
- inventaire des activités et ressources visibles, regroupées par section ;
- première table de suggestions non exclusives et volontairement limitée ;
- compteur des éléments observés, suggérés et non classés ;
- page de rapport accessible depuis les actions des cours pour les utilisateurs disposant de `moodle/course:update` ;
- présentation responsive, chaînes FR/EN et premiers tests PHPUnit.

Cette tranche ne constitue pas encore une fonctionnalité validée. Les associations sont fondées sur le type de module et doivent être considérées comme des hypothèses très générales. La présence d'un module ne prouve ni son usage pédagogique, ni l'activité réelle des apprenants. Le rapport n'analyse aucune donnée individuelle.

L'intégration de `local_abcld` n'est pas encore implémentée : aucun accès à ses tables ou classes internes n'est ajouté. Elle fera l'objet d'une étape séparée après définition et validation d'un contrat public entre les deux plugins.

**État de validation :** les tests sont ajoutés au dépôt mais ne sont pas déclarés réussis avant exécution CI sur les plateformes Moodle/Iomad de référence. Les tests manuels de permissions, sections masquées, accessibilité et responsive restent nécessaires.


### 11.1 Couverture PHPUnit ajoutée au prototype

Les tests de la classe d'analyse couvrent désormais aussi des cas structurels et de visibilité :

- cours vide : compteurs à zéro, sections conservées et états vides cohérents ;
- cours multi-sections : ordre des sections, ordre des activités dans une section et rattachement à la bonne section ;
- activité masquée : visibilité évaluée dans le contexte de l'utilisateur courant, avec comparaison entre apprenant et formateur disposant des droits d'édition ;
- activités tierces inconnues : absence de suggestion automatique sans suppression de l'inventaire (la règle de classement inconnue est testée séparément) ;
- associations multiples : un forum peut contribuer à plusieurs dimensions sans être compté comme plusieurs activités observées ;
- confidentialité : le rapport ne fournit pas de champs de données individuelles d'apprenants.

Ces tests PHPUnit ne remplacent pas les validations navigateur, les tests de contrôle d'accès sur la page HTTP ni les scénarios d'isolation multi-entreprises Iomad. Ces derniers restent des contrôles d'intégration distincts et ne doivent pas être considérés comme couverts par la seule exécution de la classe d'analyse.


### 11.2 Contrôle d'accès HTTP du rapport

Le test navigateur `tests/ci/learner-course-check.cjs` ouvre directement l'URL du rapport avec un compte apprenant inscrit au cours. Il vérifie que l'apprenant ne reçoit jamais le rapport, même en contournant l'absence du raccourci dans l'interface, et que Moodle renvoie un refus d'autorisation explicite. Le test est exécuté sur les plateformes où la suite navigateur est activée, y compris les matrices Iomad.
