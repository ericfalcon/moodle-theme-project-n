# Project N — Centre de tâches de l'administration

**Statut :** première implémentation avec recherche textuelle, en cours de validation CI.

## Objectif

Proposer aux administrateurs de plateforme une porte d'entrée orientée tâches, distincte de l'arborescence native, sans remplacer cette dernière. La page est enregistrée dans la catégorie native « Thèmes » et protégée par la capacité Moodle `moodle/site:config`.

Le tableau de bord des gestionnaires d'entreprise Iomad reste un espace métier séparé. Cette page ne le remplace pas et ne lui expose aucune opération.

## Source des destinations

La page ne maintient aucune liste exhaustive codée en dur. Elle parcourt l'arbre d'administration retourné par `admin_get_root(false, false)` et utilise les objets natifs :

- `get_children()` pour parcourir les catégories ;
- `check_access()` pour appliquer les permissions de chaque nœud ;
- `is_hidden()` pour respecter les éléments masqués ;
- `get_settings_page_url()` pour obtenir les destinations natives des pages.

Le parcours est récursif : les pages imbriquées sont regroupées sous leur catégorie de premier niveau et conservent leur chemin d'administration en complément du libellé. Les entrées de plugins tiers sont donc découvertes par le mécanisme natif, sans registre parallèle Project N.

Les éléments sans méthode de contrôle d'accès ou sans URL native exploitable sont ignorés (échec fermé). Le lien vers `/admin/index.php` conserve un accès direct à l'administration Moodle complète. Un formulaire GET permet de rechercher dans les libellés des pages et leur chemin de catégorie. La recherche ne modifie pas les droits : elle filtre uniquement les entrées déjà autorisées par l'arbre natif. Le formulaire dispose d'un libellé visible, d'un état de résultats annoncé et d'une action pour effacer le filtre.

## Compatibilité

Le code s'appuie sur les contrats historiques `admin_category`, `admin_externalpage` et leurs méthodes, toujours présents dans Iomad 5.2. Moodle 5.3 expose ces contrats via ses classes modernisées et leurs alias de compatibilité. Les tests d'intégration doivent confirmer les versions exécutées ; cette note d'architecture ne vaut pas validation runtime.

## Tests attendus

- rendu du centre avec l'administrateur de plateforme ;
- filtrage des pages masquées et des pages sans droit ;
- conservation des catégories et pages fournies par les plugins ;
- audit axe-core aux largeurs 320, 390, 768 et 1280 px ;
- accès refusé aux utilisateurs ne disposant pas de `moodle/site:config` (contrôle Playwright avec un apprenant dédié) ;
- fonctionnement inchangé du tableau de bord métier Iomad.

## Contrats de l'arbre vérifiés dans les forks

L'inspection des sources des forks a confirmé les méthodes utilisées :

| Plateforme | Source | Contrat observé |
|---|---|---|
| Moodle 4.5 | `ericfalcon/moodle`, `MOODLE_405_STABLE`, `lib/adminlib.php` | `admin_category::get_children()`, `check_access()`, `is_hidden()`, `get_settings_page_url()` ; pages externes et pages de réglages exposent également les contrôles d'accès et URL |
| Iomad 4.5 | `ericfalcon/iomad`, `IOMAD_405_STABLE`, `lib/adminlib.php` | mêmes contrats historiques |
| Iomad 5.2 | `ericfalcon/iomad`, `IOMAD_502_STABLE`, `public/lib/adminlib.php` | mêmes contrats historiques |
| Moodle 5.3 | `ericfalcon/moodle`, `MOODLE_503_STABLE`, `admin/classes/setting/tree/` | classes modernisées `category` et `externalpage`, méthodes équivalentes et alias de compatibilité des anciennes classes |

Le fournisseur Project N n'effectue donc pas de branchement par version ni de test de type concret : il consomme les méthodes publiques partagées. Les essais de la matrice restent nécessaires pour valider l'intégration réelle.
