# Project N — Paramétrage, administration et présentation Iomad

**Statut :** cadrage d'architecture à implémenter par tranches.
**Références :** P0-CADRAGE, P0-IOMAD-ADMINISTRATION, P0-REX-EPURE-PROJECTN, P1-DESIGN-SYSTEM, P1-NAVIGATION-GLOBALE, P1-NAVIGATION-PROTOTYPE.

Ce document formalise les décisions prises pour le prochain chantier. Il ne prétend pas que les interfaces décrites sont déjà implémentées ou validées en exécution.

## 1. Références de conception : ne pas confondre les rôles

| Référence | Ce que Project N en reprend | Ce qu'il ne faut pas en reprendre |
|---|---|---|
| Chamilo | Ergonomie de l'administration : domaines fonctionnels, pictogrammes, cartes, accès directs, parcours simples et lisibles | Copie de l'architecture ou de l'identité visuelle de Chamilo |
| Épure | Référence technique pour le vocabulaire configurable, les réglages Moodle et la protection des personnalisations | Sa page d'accueil d'administration comme modèle graphique |
| Moodle et Iomad | Fonctionnalités, données, permissions, contextes, navigation et règles métier | Aucun contournement ni duplication de leur logique métier |

L'administration Project N doit donc être conçue visuellement à partir de la logique de Chamilo. Épure est une référence d'implémentation pour le vocabulaire, pas le modèle ergonomique de cette administration.

## 2. Principes d'architecture

1. Moodle et Iomad restent propriétaires des règles métier, des capacités, des contextes et des contrôles d'accès.
2. Project N peut créer ses propres pages, espaces, vues synthétiques et parcours fonctionnels. Il s'appuie sur les API, services, événements, contextes, capacités et mécanismes d'extension Moodle/Iomad ; il ne crée pas une seconde couche d'autorisation ni une copie des règles métier.
3. Toute fonction ou destination doit rester accessible par les mécanismes natifs, y compris les extensions tierces.
4. Le fonctionnement Moodle standard ne doit dépendre d'aucune classe, table ou API Iomad.
5. Les fonctions Iomad sont conditionnelles à la présence réelle d'Iomad et aux droits effectifs dans le contexte courant.
6. Les personnalisations de site, d'entreprise et d'utilisateur doivent être distinguées explicitement.
7. Aucun écran ne doit être considéré comme validé avant les tests fonctionnels, responsive et d'accessibilité.

## 3. Système de réglages Project N

Le dépôt possède désormais un `settings.php` à la racine. Les premiers réglages du tableau de bord y sont déclarés sur la page de paramètres de thème créée par Moodle ; les nouveaux réglages doivent rester cohérents avec les portées et principes décrits ci-dessous.

### 3.1 Organisation proposée

| Domaine | Réglages candidats | Portée à étudier |
|---|---|---|
| Identité visuelle | aucun réglage parallèle dans Project N ; consommation des mécanismes natifs | Moodle standard : réglages natifs Boost/Moodle ; Iomad : identité native par entreprise |
| Vocabulaire | termes des cours, apprenants, formateurs, entreprises et départements ; formes grammaticales | site ; entreprise Iomad |
| Navigation | destinations visibles, ordre, libellés, pictogrammes, comportement mobile | site ; préférences utilisateur limitées |
| Espaces | présentation des espaces apprenant et formateur, cartes et raccourcis | site ; préférences utilisateur |
| Affichage et accessibilité | densité, préférences d'affichage, respect des modes de couleur | site ; utilisateur |
| Fonctionnalités du thème | activation de fonctions de présentation facultatives | site, jamais au détriment des fonctions Moodle/Iomad |

Chaque réglage doit préciser sa portée, sa valeur par défaut, sa permission d'administration, son comportement en absence d'Iomad et son effet sur les caches. Éviter les réglages redondants ou les options techniques exposées inutilement.

### 3.2 Portée et priorité

- **Site :** valeur de référence définie par l'administrateur de plateforme.
- **Identité visuelle :** ne relève pas des réglages Project N. Moodle standard utilise les réglages natifs Boost/Moodle ; Iomad utilise ses réglages natifs par entreprise. Project N ne crée ni moteur ni stockage parallèle.
- **Entreprise Iomad :** une portée entreprise ne peut être utilisée que pour les réglages pour lesquels Iomad fournit déjà un mécanisme fiable et isolé.
- **Utilisateur :** uniquement pour les préférences personnelles qui ont un sens fonctionnel ; elles ne doivent pas pouvoir modifier l'identité ou les règles communes.

La priorité de résolution proposée est : préférence utilisateur autorisée > surcharge entreprise autorisée > valeur du site > valeur par défaut du thème. Cette règle ne s'applique qu'aux paramètres explicitement déclarés surchargeables ; elle ne doit pas être généralisée automatiquement.

## 4. Vocabulaire configurable

Le vocabulaire doit être un système fonctionnel, comparable dans son ambition à celui d'Épure, et non une simple liste de remplacements CSS ou de libellés propres au tableau de bord.

### 4.1 Concepts

Prévoir au minimum les concepts suivants :
- cours / formation / parcours / module ;
- étudiant / apprenant / stagiaire / participant ;
- enseignant / formateur / tuteur / intervenant ;
- entreprise et département dans les environnements Iomad.

Pour les termes personnalisés, enregistrer les formes nécessaires : singulier, pluriel, genre et règles grammaticales utiles. Les libellés des espaces apprenant et formateur doivent être dérivés de ces concepts : ne pas figer « Mes formations » ou « Formations que j'anime » dans les templates.

### 4.2 Langues et personnalisation

- Définir explicitement les langues dont la réécriture grammaticale est prise en charge.
- Préserver les placeholders, variables, balises HTML, URL, entités et paramètres.
- Ne pas écraser une personnalisation manuelle de langue faite par l'administrateur.
- Prévoir une opération de réapplication après mise à jour des packs de langue.
- Prévoir une restauration qui retire uniquement les chaînes effectivement écrites par Project N.

### 4.3 Cohabitation avec Épure

Épure et Project N peuvent être installés sur un même site et écrire dans le mécanisme global `tool_customlang`. Il est donc interdit de copier le mécanisme d'Épure sans résoudre la provenance des chaînes.

Avant toute implémentation, définir et tester :
- comment chaque thème identifie les chaînes qu'il a écrites ;
- comment éviter qu'un thème réécrive les chaînes de l'autre ;
- comment le retrait ou la réinitialisation d'un thème préserve les personnalisations de l'autre ;
- comment traiter une chaîne déjà personnalisée manuellement ;
- comment se comporter lorsque les deux thèmes proposent des vocabulaires différents.

**Décision de sécurité :** tant que cette provenance et la cohabitation ne sont pas garanties, ne pas appliquer automatiquement de réécriture globale de `tool_customlang`. Un prototype isolé peut être développé avec une portée strictement contrôlée, mais pas livré comme moteur global.

### 4.4 Intégration Iomad

Ne pas présumer que le gestionnaire de chaînes Moodle standard est utilisé dans tous les contextes Iomad. Vérifier les string managers des branches Iomad 4.5 et 5.2 et les mécanismes d'apparence par entreprise. L'isolation entreprise doit être garantie côté serveur.

## 5. Navigation primaire

La cible est une navigation Project N unique, illustrée par des pictogrammes et des libellés, qui remplace visuellement la navigation primaire Moodle lorsque le contexte le permet.

Cela ne signifie pas supprimer les fonctions natives :
- conserver les destinations natives accessibles ;
- agréger les éléments fournis par Moodle et les plugins lorsque cela est possible ;
- conserver les contrôles d'accès et les URLs natives ;
- prévoir un accès « Plus » pour les destinations secondaires non prioritaires, sans perte d'éléments ;
- conserver la navigation secondaire, le fil d'Ariane, l'index de cours et la navigation d'activité Moodle/Iomad dans leur contexte ;
- conserver les sorties de plugins et les points d'extension.

Ne pas masquer simplement la navigation native en CSS tant que toutes ses destinations et extensions ne sont pas préservées. Le comportement doit être vérifié sur Moodle 4.5, 5.2, 5.3 et Iomad 4.5/5.2 selon les environnements disponibles.

## 6. Tableau de bord personnel et espaces

### 6.1 Apprenant et formateur

Un utilisateur peut être apprenant dans certains cours et formateur dans d'autres. Le tableau de bord doit donc présenter les deux ensembles indépendamment, sans imposer un profil exclusif.

Les intitulés et les textes sont produits à partir du vocabulaire configuré. Les raccourcis Participants, Notes, Paramètres du cours et Analyse pédagogique restent contextualisés à chaque cours et conditionnés par les capacités Moodle.

### 6.2 Blocs Moodle et Iomad

Le tableau de bord personnel doit préserver :
- les blocs natifs ajoutés par l'administrateur ;
- les blocs fournis par Moodle, Iomad et les plugins ;
- les préférences de disposition et de visibilité autorisées ;
- les mécanismes natifs d'ajout, déplacement et suppression des blocs.

Le tableau de bord Iomad du gestionnaire d'entreprise est un bloc natif métier, généralement visible lorsque les droits le permettent. Project N ne doit ni le remplacer par un deuxième tableau de bord ni dupliquer sa logique. Il faut en revanche reprendre sa présentation pour l'intégrer au design system Project N : cartes, hiérarchie, pictogrammes, lisibilité, responsive et états de focus.

Le bloc doit continuer à consommer les données, URLs, catégories, actions, capacités et contextes fournis par Iomad. Les entrées de menu dynamiques déclarées par les extensions Iomad doivent être conservées. Aucune liste exhaustive codée en dur ne doit remplacer ce mécanisme.

### 6.3 Chronologie et calendrier

- Si la chronologie ne contient aucune action, afficher un état vide compact.
- Le calendrier doit rester navigable et accessible, mais son rendu visuel ne doit pas répéter inutilement une longue chaîne de cellules « aucun événement ».
- Les informations nécessaires aux lecteurs d'écran, les commandes de navigation mensuelle et les liens vers le calendrier complet doivent rester disponibles.

## 7. Administration Project N : modèle inspiré de Chamilo

La page d'accueil d'administration Project N doit être une porte d'entrée orientée tâches, visuellement distincte de l'arborescence native Moodle. Project N peut également proposer des pages dédiées et de nouveaux parcours d'administration : il ne s'agit pas de limiter le thème à un habillage des pages natives. Ces pages doivent appeler les mécanismes Moodle/Iomad existants et respecter leurs contrats d'accès.

### 7.1 Domaines fonctionnels initiaux

| Domaine | Exemples de destinations |
|---|---|
| Utilisateurs | comptes, cohortes, inscriptions, rôles |
| Formations | cours, catégories, formats, gestion des cours |
| Organisation | entreprises, départements et structures Iomad |
| Apparence | identité, vocabulaire, navigation, espaces |
| Fonctionnalités | activités, plugins et extensions |
| Suivi et rapports | rapports, journaux, suivi pédagogique |
| Plateforme | sécurité, serveur, maintenance et performances |

Ces domaines constituent une taxonomie d'expérience Project N, pas une nouvelle source de vérité métier. Selon le besoin, une tuile peut ouvrir une page native ou une page Project N dédiée qui compose plusieurs informations et actions. Dans ce second cas, les données proviennent des API/services Moodle ou Iomad, les capacités sont vérifiées dans le contexte pertinent et les opérations restent exécutées par les mécanismes natifs. Les catégories vides ou inaccessibles ne doivent pas être affichées.

### 7.2 Construction dynamique et droits

- Construire les domaines à partir de l'arbre d'administration Moodle/Iomad, des capacités et des points d'extension disponibles, puis les enrichir avec les pages et parcours Project N réellement implémentés. Ne pas inventer des destinations natives ni coder en dur une liste exhaustive de plugins.
- Vérifier les droits avec les contrôles natifs de chaque page/catégorie ; ne pas se fier à un nom de rôle.
- Distinguer administration de plateforme et gestion d'entreprise Iomad.
- Un gestionnaire d'entreprise ne doit jamais voir des actions d'administration système qui lui sont interdites.
- Conserver l'arborescence et la recherche d'administration natives comme accès complet et solution de repli.
- Préserver les entrées apportées par les plugins tiers.

### 7.3 Présentation

- Cartes ou tuiles regroupées par domaines, avec pictogramme, titre et description courte.
- Accès directs aux tâches courantes, sans multiplier les niveaux de navigation.
- Hiérarchie visuelle et libellés compréhensibles par des administrateurs non techniques.
- Mise en page responsive et navigation clavier complète.
- Ne pas recréer le tableau de bord métier Iomad ni dupliquer ses opérations. Une page d'accueil Project N distincte est légitime si elle sert de cockpit orienté tâches et délègue les opérations aux API et pages natives ; elle peut agréger des indicateurs et raccourcis sans remplacer les mécanismes Iomad.

## 8. Plan de réalisation

| Lot | Livrable | Conditions de passage |
|---|---|---|
| A — inventaire | cartographie du paramétrage existant, réglages Iomad, blocs, admin tree et points d'extension | code et contrats des versions cibles identifiés |
| B — socle des réglages | `settings.php`, catégories et helpers de lecture des réglages | tests de valeurs par défaut, permissions, caches et Moodle sans Iomad |
| C — vocabulaire | modèle de données et formulaire, puis moteur contrôlé | provenance, réversibilité, non-écrasement et cohabitation Épure démontrés |
| D — identité et navigation | intégration de l'identité native Moodle/Iomad et navigation primaire illustrée | aucun réglage de marque parallèle ; aucune destination native ou extension perdue |
| E — présentation Iomad | amélioration du rendu du bloc natif de tableau de bord Iomad | données, actions, droits et isolation inchangés |
| F — administration | accueil Project N orienté tâches, pages dédiées et parcours d'administration inspirés de Chamilo | arbre natif, plugins, permissions et recherche conservés ; API et règles métier Moodle/Iomad réutilisées |
| G — validation | tests fonctionnels, multi-version, responsive et accessibilité | aucune régression connue ; résultats documentés |

Les lots peuvent être préparés en parallèle lorsque leurs contrats sont indépendants, mais les dépendances de sécurité et de provenance doivent être levées avant la livraison du moteur de vocabulaire.

## 9. Stratégie de tests

### Fonctionnel et sécurité
- site Moodle sans Iomad ;
- Iomad avec administrateur plateforme, gestionnaire d'entreprise et utilisateur multi-entreprises ;
- utilisateur apprenant et formateur dans des cours différents ;
- plugins qui ajoutent des entrées à l'administration et à la navigation ;
- blocs natifs ajoutés, masqués, déplacés et configurés ;
- accès direct à une URL interdite ;
- changement d'entreprise et absence de fuite de données entre deux entreprises ;
- thème Épure installé simultanément avec Project N, vocabulaire différent et opérations de restauration indépendantes.

### Responsive et accessibilité
- 320, 390, 768 et 1440 CSS px, zoom 200 % ;
- clavier seul, focus visible, ordre de lecture, noms accessibles et annonces d'état ;
- axe-core sans masquer ni réduire les assertions ;
- lecteur d'écran (NVDA et TalkBack) ;
- contrastes, cibles tactiles et absence de débordement horizontal global.

### Compatibilité
Tester réellement les branches disponibles de Moodle 4.5 à 5.3 et Iomad 4.5/5.2. Distinguer dans la documentation les validations statiques, les tests automatisés et les contrôles manuels. Ne pas déclarer une version validée si elle n'a pas été exécutée.

## 10. Hors périmètre et interdictions

- Ne pas modifier le cœur Moodle ou Iomad pour obtenir le rendu.
- Ne pas dupliquer les règles métier ou les contrôles d'accès.
- Ne pas remplacer ni dupliquer les fonctions métier du bloc Iomad ; Project N peut toutefois créer un accueil administratif distinct, des pages de synthèse et des parcours complémentaires s'appuyant sur les API Iomad.
- Ne pas prendre l'administration Épure comme référence graphique.
- Ne pas supprimer la navigation secondaire Moodle/Iomad.
- Ne pas coder en dur les termes configurables dans les templates.
- Ne pas écraser les personnalisations manuelles de langue.
- Ne pas revendiquer des tests ou compatibilités qui n'ont pas été réellement exécutés.
