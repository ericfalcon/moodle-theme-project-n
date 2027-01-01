# Project N — Cockpit d’administration

**Statut :** première implémentation en cours de validation CI. Ce document décrit le périmètre du lot, pas une conformité déjà démontrée.

## Objectif

Proposer une porte d’entrée d’administration orientée tâches, inspirée par la clarté de Chamilo, tout en conservant l’arbre d’administration Moodle/Iomad comme source de vérité et accès exhaustif.

## Implémentation du premier lot

- Une page dédiée est enregistrée dans l’arbre natif sous Administration > Thèmes > Project N.
- L’accès à cette page est protégé par la capacité moodle/site:config : il s’agit du cockpit de l’administration de plateforme, pas du tableau de bord métier du gestionnaire d’entreprise Iomad.
- Les domaines sont construits dynamiquement à partir des catégories de premier niveau de l’arbre natif.
- Les raccourcis sont collectés récursivement dans les catégories, avec une limite de cinq liens par domaine pour préserver la lisibilité.
- Les nœuds masqués ou non accessibles sont écartés au moyen des méthodes natives is_hidden() et check_access().
- Les destinations sont générées avec get_settings_page_url() ; Project N ne reconstruit pas les URL des pages natives.
- La recherche et l’arborescence d’administration natives restent accessibles depuis le cockpit.
- Les pages et catégories apportées par les extensions tierces sont conservées dès lors qu’elles sont exposées dans l’arbre natif et accessibles.

## Compatibilité API étudiée

L’implémentation utilise les contrats historiques admin_get_root(), admin_category::get_children(), check_access(), is_hidden() et get_settings_page_url(). Les branches consultées confirment ces méthodes dans Moodle 4.5 et Iomad 5.2. Moodle 5.3 expose également ces contrats via ses classes d’arbre modernisées et ses alias de compatibilité.

Cette vérification de code source ne remplace pas l’exécution des tests d’intégration sur chaque plateforme.

## Limites assumées

- Les catégories natives sont affichées avec leur intitulé natif ; la taxonomie UX est donc volontairement dynamique dans cette première tranche.
- Les raccourcis sont limités à cinq par catégorie. La page de catégorie native permet de poursuivre vers les autres entrées.
- Aucun indicateur métier n’est calculé ou agrégé par le thème.
- Le cockpit n’est pas destiné aux gestionnaires d’entreprise Iomad ; leur espace métier natif reste distinct.
- La navigation native, ses recherches et les pages de configuration conservent leurs contrôles d’accès.

## Validation à effectuer

- installation et navigation sur Moodle 4.5 et 5.3 ;
- installation et navigation sur Iomad 4.5 et 5.2 ;
- accès direct avec un compte dépourvu de moodle/site:config ;
- vérification des extensions qui ajoutent des catégories/pages à l’arbre ;
- axe-core à 320, 390, 768 et 1280 CSS px ;
- navigation clavier et contrôle du focus.
