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

### 4.1 Entrée par intention pédagogique

Présenter en premier quatre entrées compréhensibles par un formateur :
1. **Transmettre** — déposer ou structurer des contenus, documents et ressources.
2. **Faire pratiquer** — proposer un entraînement, une production ou une mise en activité.
3. **Évaluer** — recueillir des productions et vérifier les acquis.
4. **Collaborer** — organiser les échanges, le partage et la construction collective.

Ces entrées sont une aide à la décision Project N, pas une nouvelle classification métier Moodle. Elles ne doivent pas être confondues avec les six finalités natives de Moodle 5.2+. Une activité peut servir plusieurs intentions ; le classement doit être documenté, explicable et révisable. Une activité ne doit jamais être masquée parce qu’elle n’entre pas clairement dans une catégorie.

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
