# P3 — Refonte ergonomique du sélecteur d’activités et de ressources

> Audit statique des sources Moodle/Iomad et proposition d’architecture. Les conclusions d’exécution, de compatibilité et d’accessibilité restent à établir par des tests sur plateformes installées.

## 1. Objectif

Faire évoluer l’ajout d’activités et de ressources vers une expérience guidée, lisible et mobile-first, inspirée de la simplicité de repérage de Chamilo 1.x.

Le sélecteur est un parcours majeur de l’espace formateur. Il doit aider à choisir un outil à partir de l’intention pédagogique, sans exiger la connaissance préalable du catalogue Moodle. Cette couche de guidage ne remplace ni le catalogue natif ni les règles de disponibilité.

## 2. Constat issu des sources

### Moodle 4.5 et Iomad 4.5

Le sélecteur appartient à `core_course` :
- templates `course/templates/activitychooser.mustache`, `activitychooserbutton.mustache` et `local/activitychooser/*` ;
- contrôleur AMD `course/amd/src/activitychooser.js` ;
- modules AMD dédiés au dialogue, au dépôt des données et aux sélecteurs DOM ;
- récupération des éléments via le service Web `core_course_get_course_content_items` ;
- favoris via les services Web natifs d’ajout et de retrait des favoris ;
- pied de dialogue via `core_course_get_activity_chooser_footer`.

Le template principal présente une recherche, des onglets (favoris, recommandations, toutes les options, activités et ressources selon les données disponibles), des cartes d’options, des résumés d’aide et un pied de dialogue. Le rendu des éléments utilise notamment les régions et actions DOM `data-region` et `data-action`. Les cartes exposent des actions de sélection, de favori et d’information.

Iomad 4.5 reprend dans les chemins inspectés la même structure que Moodle 4.5. Cela ne démontre pas l’absence de différences dans les autres fichiers ou dans les plugins installés.

### Moodle 5.2/5.3 et Iomad 5.2

À partir de Moodle 5.1, le propriétaire fonctionnel est déplacé vers `core_courseformat` :
- templates sous `public/course/format/templates/*` ;
- modules AMD sous `public/course/format/amd/src/*` ;
- bouton de sélection rendu par le format de cours ;
- dialogue piloté par `core_courseformat/local/activitychooser/dialogue` ;
- chargement des éléments d’une section par `core_courseformat_get_section_content_items`.

Le modèle de présentation a évolué. Le conteneur expose des onglets générés à partir des catégories de finalité et des éléments disponibles. Les sources inspectées de Moodle 5.2 et 5.3 sont identiques pour les templates principaux examinés. Les fichiers correspondants d’Iomad 5.2 sont identiques à ceux de Moodle 5.2 dans les chemins examinés.

Le générateur natif `exporter.js` construit les onglets :
- Toutes ;
- Favoris ;
- Recommandées ;
- Administration ;
- Évaluation ;
- Collaboration ;
- Communication ;
- Contenu ;
- Contenu interactif.

Les catégories de finalité sont déterminées à partir des métadonnées des modules (`purpose` et `otherpurpose`). Elles ne constituent pas une taxonomie pédagogique universelle et leur disponibilité dépend des modules installés et de leurs déclarations. Les favoris et recommandations sont des états distincts des catégories.

## 3. Ruptures de compatibilité à respecter

| Sujet | Moodle/Iomad 4.5 | Moodle 5.2/5.3 et Iomad 5.2 |
|---|---|---|
| Namespace | `core_course` | `core_courseformat` |
| Templates | `course/templates` | `course/format/templates` |
| Modules AMD | `course/amd/src` | `course/format/amd/src` |
| Données de section | `core_course_get_course_content_items` | `core_courseformat_get_section_content_items` |
| Contrôleur | `core_course/activitychooser` et modules locaux | `core_courseformat/local/activitychooser/*` |
| Catégories | onglets natifs et filtres du sélecteur historique | onglets produits par `exporter.js` à partir des finalités |
| Bootstrap | conventions Bootstrap 4 | conventions Bootstrap 5 |

Conséquence : aucune surcharge Mustache unique ne doit être présumée compatible sur toute la plage. Il faut d’abord rechercher les points d’extension stables et limiter les adaptations à des composants identifiés. Ne pas recopier le template complet du cœur si une personnalisation CSS ou un point d’extension suffit.

## 4. Proposition d’expérience Project N

### 4.1 Entrée par expérience d’apprentissage — ABC Learning Design

Prendre **ABC Learning Design (ABC-LD)** comme référentiel principal de guidage pédagogique. Le sélecteur propose six types d’expérience d’apprentissage, présentés avec des verbes et des explications compréhensibles :

1. **Acquisition** — lire, regarder, écouter et consulter des contenus ou des ressources.
2. **Discussion** — échanger, argumenter et confronter des points de vue.
3. **Investigation (Inquiry)** — rechercher, explorer, questionner et analyser des informations.
4. **Pratique (Practice)** — s’entraîner, expérimenter, appliquer et recevoir des rétroactions.
5. **Collaboration** — construire ou résoudre quelque chose avec d’autres apprenants.
6. **Production** — créer, concevoir et formaliser une production.

Ces six types décrivent des expériences d’apprentissage, pas des catégories exclusives d’activités Moodle. Une même activité peut contribuer à plusieurs types selon la consigne, les interactions, les ressources et le scénario. L’ordre des six types n’est pas une progression obligatoire.

Les quatre intentions initialement envisagées (transmettre, faire pratiquer, évaluer, collaborer) ne constituent donc plus une taxonomie parallèle. Elles peuvent rester des filtres secondaires ou des caractéristiques fonctionnelles si les tests utilisateurs démontrent leur utilité.

La correspondance entre modules Moodle et types ABC-LD doit être explicable, documentée, révisable et, lorsque l’information est insuffisante, signalée comme indicative. Aucun élément du catalogue ne doit être masqué parce qu’il ne correspond pas clairement à un type.

### 4.1.1 Articulation avec Bloom révisée (2001)

Bloom révisée et ABC-LD répondent à deux questions différentes :
- ABC-LD aide à décrire **comment l’apprenant s’engage dans l’apprentissage** (acquisition, discussion, investigation, pratique, collaboration, production).
- La taxonomie révisée de Bloom aide à préciser **les processus cognitifs et les objectifs visés** (mémoriser, comprendre, appliquer, analyser, évaluer, créer), ainsi que les dimensions de connaissances (factuelles, conceptuelles, procédurales, métacognitives).

Ne jamais établir de correspondance exclusive entre un type ABC-LD et un niveau de Bloom. Une discussion peut mobiliser la compréhension, l’analyse ou l’évaluation ; une production peut mobiliser plusieurs processus cognitifs. Bloom constitue une aide complémentaire à la formulation et à l’analyse des objectifs, pas un classement automatique des modules.
### 4.2 Accès complet et outils transversaux

Conserver des accès visibles à :
- toutes les activités et ressources disponibles ;
- la recherche native ;
- les favoris ;
- les recommandations natives, lorsqu’elles existent ;
- les informations détaillées de chaque élément ;
- les outils d’administration ou de gestion proposés par les plugins ;
- les fonctions spécifiques ajoutées par les plugins tiers.

Le classement par intention ne remplace donc pas les catégories natives et ne réduit jamais le catalogue. Le formateur doit pouvoir retrouver un élément par son nom même s’il ne sait pas dans quelle intention le classer.

### 4.3 Présentation des éléments

Chaque carte devrait comporter :
- une icône native et un libellé visible ;
- une description courte issue de la documentation du module lorsqu’elle est disponible ;
- une explication d’usage en langage formateur, si Project N en fournit une ;
- un indicateur facultatif de caractéristiques utiles (par exemple évaluable ou collaboratif), uniquement si l’information est fiable ;
- une action principale explicite pour ajouter l’élément ;
- des actions secondaires distinctes pour le favori et les détails.

Ne pas inventer de niveau de difficulté, de durée, de modalité ou de bénéfice pédagogique à partir du seul nom du module. Les caractéristiques non disponibles restent absentes.

### 4.4 Parcours et responsive

- Sur smartphone : recherche accessible dès l’ouverture, catégories navigables sans défilement horizontal obligatoire, cartes en une colonne, contenu du dialogue défilant et actions essentielles toujours accessibles.
- Sur tablette et desktop : navigation par catégories et grille de cartes lorsque la largeur le permet.
- Garder le contexte de la section et le retour après ajout.
- Éviter les étapes inutiles : une sélection doit continuer vers le formulaire natif de paramétrage du module.
- Préserver les extensions de plugins qui ajoutent des éléments ou des panneaux au sélecteur.

## 5. Architecture technique proposée

1. **Ne pas créer de moteur d’ajout parallèle.** Le choix final, les URL, la création, les formulaires et les autorisations restent natifs.
2. **Séparer la taxonomie pédagogique de l’inventaire Moodle.** Le classement Project N ne fait que présenter des éléments déjà fournis par le sélecteur natif.
3. **Construire un adaptateur de présentation par génération** seulement si les points d’extension du cœur ne permettent pas un rendu commun : génération historique 4.5 et génération `core_courseformat` 5.1+.
4. **Éviter de dupliquer les contrôleurs AMD natifs.** Les favoris, la recherche, la sélection, les résumés, le pied de dialogue, les événements et les extensions doivent continuer à fonctionner.
5. **Ne pas dépendre de noms de plugins codés en dur** pour déterminer la disponibilité. Utiliser les données de modules effectivement fournies par Moodle.
6. **Ne pas faire de requêtes directes aux tables Iomad.** L’expérience reste pilotée par le contexte, les capacités et les API de la plateforme.
7. **Préserver les formats de cours tiers.** Le bouton et le contexte d’ajout peuvent être fournis par un format de cours ; ne pas supposer que tous les formats ont le même DOM.

## 6. Accessibilité

Critères d’acceptation :
- parcours complet au clavier, ordre de focus cohérent et focus visible ;
- dialogue correctement nommé, ouverture/fermeture et retour du focus vérifiés ;
- onglets ou contrôles de catégories conformes à leur sémantique et utilisables au clavier ;
- cartes et actions avec noms accessibles distincts ;
- favoris annoncés avec leur état et libellé d’action correct ;
- changements de résultats de recherche et chargements annoncés sans annonces excessives ;
- zoom à 200 % et reflow à 320 CSS px sans débordement global ;
- cibles tactiles adaptées ;
- tests axe-core complétés par des contrôles manuels NVDA et TalkBack.

Ne pas corriger les défauts en supprimant des fonctionnalités ou en élargissant artificiellement les exclusions axe-core. Vérifier également les défauts provenant du cœur et les documenter séparément.

## 7. Plan de validation

### Audit runtime à réaliser

| Plateforme | Contrôle requis |
|---|---|
| Moodle 4.5 | dialogue, recherche, favoris, recommandations, catégories, ajout, détails, extensions |
| Iomad 4.5 | mêmes scénarios et vérification des éventuels écarts Iomad |
| Moodle 5.2 | nouveau contrôleur, catégories natives et API de section |
| Moodle 5.3 | mêmes scénarios, contrôle des changements de la branche |
| Iomad 5.2 | équivalence avec Moodle 5.2 et absence de régression multi-entreprise |

Les environnements CI actuels couvrent Moodle 4.5 et 5.3 ainsi qu’Iomad 4.5 et 5.2. Moodle 5.2 devra être ajouté à une validation dédiée ou à la matrice étendue avant de revendiquer son test.

### Scénarios

1. Ouvrir le sélecteur dans une section de cours standard.
2. Rechercher une activité par nom et vider la recherche.
3. Ajouter puis retirer un favori et vérifier la persistance.
4. Consulter le résumé d’un module.
5. Ajouter une activité et vérifier l’ouverture du formulaire natif.
6. Ajouter une ressource.
7. Vérifier les éléments issus d’un plugin tiers.
8. Vérifier un module masqué ou indisponible selon les capacités.
9. Vérifier le contexte de section après ajout.
10. Rejouer les scénarios à 320, 390, 768 et 1280 CSS px, au clavier et avec un lecteur d’écran.

## 8. Décisions restant à prendre après prototype

- Valider les quatre intentions et les libellés avec des formateurs.
- Établir la table de correspondance des finalités Moodle vers les intentions Project N, avec les cas ambigus et les modules tiers.
- Déterminer si la présentation peut être obtenue par styles et hooks, ou si un override de template ciblé est nécessaire.
- Mesurer la facilité à trouver une activité par tâche utilisateur, plutôt que de retenir uniquement une préférence esthétique.

## 9. Sources inspectées

Dépôts et branches de référence :
- Moodle `ericfalcon/moodle`, branche `MOODLE_405_STABLE` : `course/templates/activitychooser.mustache`, `course/templates/local/activitychooser/item.mustache`, `course/amd/src/activitychooser.js`, `course/amd/src/local/activitychooser/repository.js`, `course/amd/src/local/activitychooser/selectors.js`.
- Iomad `ericfalcon/iomad`, branche `IOMAD_405_STABLE` : mêmes chemins historiques inspectés.
- Moodle `ericfalcon/moodle`, branches `MOODLE_502_STABLE` et `MOODLE_503_STABLE` : `public/course/format/templates/activitychooser.mustache`, `local/activitychooser/modchoosercontainer.mustache`, `local/activitychooser/tabcontent.mustache`, `local/activitychooser/item.mustache`, `public/course/format/amd/src/local/activitychooser/exporter.js`, `dialogue.js`, `repository.js` et `selectors.js`.
- Iomad `ericfalcon/iomad`, branche `IOMAD_502_STABLE` : mêmes templates principaux et modules AMD du nouveau sélecteur inspectés.

**Limite de preuve :** il s’agit d’un audit statique de sources de branches. Il ne prouve ni le rendu réel, ni l’accessibilité effective, ni le comportement des plugins tiers, ni l’équivalence complète des forks Iomad.


## 10. Rapport d’analyse pédagogique du cours — ABC Learning Design

Ajouter à moyen terme une page **Rapports > Analyse pédagogique** destinée aux enseignants/formateurs disposant des capacités nécessaires dans le cours. Cette page ne remplace pas les rapports natifs Moodle : elle apporte une lecture complémentaire de la structure pédagogique à partir d’ABC-LD.

### 10.1 Indicateurs et visualisations

Pour le cours et, si cela apporte une information fiable, pour chacune de ses sections :
- inventaire des activités et ressources disponibles ;
- répartition indicative des éléments associés aux six types ABC-LD ;
- types bien représentés, peu représentés ou non détectés ;
- répartition dans le déroulement du cours, afin de repérer une concentration ou une absence dans certaines sections ;
- liens directs vers les activités et ressources concernées ;
- explication de la méthode de classement et du niveau de confiance.

Une même activité peut apparaître dans plusieurs dimensions. Les pourcentages doivent donc préciser leur dénominateur et ne pas être présentés comme des parts exclusives totalisant nécessairement 100 %. Préférer des nombres d’éléments et des tendances lisibles à un score global opaque.

### 10.2 Limites d’interprétation

L’analyse automatique d’un cours Moodle ne permet pas de déduire avec certitude l’expérience réellement vécue par l’apprenant. Le type d’activité ne suffit pas à identifier le scénario pédagogique : un forum peut servir à discuter, enquêter, collaborer ou produire ; un devoir peut servir à s’exercer, enquêter ou produire.

En conséquence :
- distinguer les associations déduites du type de module des associations confirmées par le formateur ;
- utiliser les consignes, descriptions, paramètres et contenus uniquement lorsqu’ils sont accessibles de façon fiable et dans le respect des droits d’accès ;
- afficher « à confirmer » ou « non déterminé » lorsque les indices sont insuffisants ;
- permettre au formateur de corriger ou confirmer l’association proposée, sans modifier le comportement natif de l’activité ;
- ne jamais qualifier un cours de « mauvais », « incomplet » ou « déséquilibré » sur la seule absence d’une dimension ABC-LD ;
- ne pas imposer de quota ou de répartition idéale : le profil pertinent dépend des objectifs, du public, du contexte et du domaine professionnel.

Le rapport décrit une structure observable et propose des pistes de réflexion. Il ne prétend pas mesurer directement la qualité pédagogique, l’engagement cognitif réel ou les apprentissages acquis.

### 10.3 Pistes d’amélioration

Les recommandations doivent être contextualisées et actionnables, par exemple :
- « Plusieurs ressources sont proposées, mais aucune activité de mise en pratique n’a été identifiée dans cette section. Souhaites-tu en ajouter une ? »
- « Ce forum pourrait relever de la discussion ou de l’investigation selon la consigne donnée aux apprenants. Confirme son usage pour affiner l’analyse. »
- « Une production est demandée ; les critères de réussite ou la rétroaction ne sont pas identifiables dans les éléments analysés. Vérifie les consignes et les modalités de retour. »

Chaque recommandation renvoie vers l’élément du cours concerné ou vers le sélecteur, sans créer automatiquement une activité ni modifier le cours.

### 10.4 Articulation avec les rapports Moodle et Iomad

- Réutiliser les contextes, capacités, API et mécanismes de rapports natifs ; ne pas contourner les contrôles d’accès.
- Respecter les périmètres d’entreprise Iomad : l’analyse d’un cours ne doit jamais agréger ou exposer des données d’une autre entreprise sans autorisation explicite.
- Séparer l’analyse structurelle ABC-LD des données de suivi (achèvement, participation, notes). Ces dernières peuvent contextualiser le rapport, mais ne prouvent pas à elles seules qu’une expérience d’apprentissage a eu lieu.
- Ne pas dupliquer les rapports de notes, de participation ou d’achèvement existants.
- Prévoir une première version sans données personnelles des apprenants : analyse de la structure du cours, des activités et des ressources. Toute extension utilisant des données individuelles devra faire l’objet d’une analyse spécifique de confidentialité, de capacités et de minimisation.

### 10.5 Validation

Tester sur Moodle 4.5, Moodle 5.2/5.3, Iomad 4.5 et Iomad 5.2 :
- cours avec uniquement des ressources ;
- cours avec une seule catégorie d’activité dominante ;
- cours varié où une activité sert plusieurs types ABC-LD ;
- activités tierces et plugins non reconnus ;
- sections masquées, activités masquées et éléments indisponibles selon les capacités ;
- cours Iomad appartenant à des entreprises différentes ;
- navigation clavier, lecteur d’écran, zoom et affichage mobile ;
- exactitude des liens, respect des permissions et absence de fuite inter-entreprises.

## 11. Évolution fonctionnelle possible : storyboard ABC-LD

À distinguer du sélecteur et du rapport : un outil de scénarisation dédié pourrait permettre au formateur de composer un storyboard ABC-LD, d’y associer des objectifs Bloom, des consignes, des durées indicatives, des ressources, des activités, des modalités d’accompagnement et des évaluations.

Le thème Project N peut fournir les points d’entrée et l’intégration visuelle, mais le stockage, la version, le partage et la gestion du scénario ne doivent pas être ajoutés au thème sous forme d’un moteur métier parallèle. Étudier un plugin Moodle indépendant si le besoin est confirmé.

## 12. Articulation avec l'analyse pédagogique native et le plugin ABC-LD

Le sélecteur d'activités et le rapport d'analyse pédagogique sont deux fonctionnalités complémentaires. Le sélecteur aide le formateur à choisir un outil ; le rapport décrit la structure du cours après sa conception. Ils ne doivent pas dépendre d'un moteur de classement opaque ou d'une correspondance exclusive entre modules Moodle et types ABC-LD.

L'analyse structurelle du cours est une fonctionnalité native de Project N et reste disponible sans plugin compagnon. Le plugin `local_abcld` est facultatif : lorsqu'il est installé et accessible, il enrichit le rapport avec les storyboards et les intentions déclarées, ainsi qu'une comparaison entre scénario prévu et structure Moodle réelle. Le thème ne duplique pas le stockage, l'édition ou la génération de cours du plugin.

Les états « observé », « association suggérée », « confirmé », « intention déclarée » et « écart constaté » doivent rester distincts. Les associations automatiques sont explicables, non exclusives et jamais présentées comme des intentions certaines. Voir [P3-ANALYSE-PEDAGOGIQUE.md](P3-ANALYSE-PEDAGOGIQUE.md) pour la spécification complète.
