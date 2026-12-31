# Project N — Identité visuelle par entreprise Iomad

## Décision

Project N conserve les réglages natifs de Boost/Moodle pour une installation Moodle standard. En présence d'Iomad, l'identité visuelle relève de l'entreprise active et non d'un réglage global du thème.

Project N déclare donc le marqueur de compatibilité `$THEME->isiomadtheme = true`. Iomad peut ainsi présenter, dans la fiche native de l'entreprise et selon les capacités de l'utilisateur, ses champs d'apparence.

## Réglages natifs Iomad observés

L'analyse des branches Iomad 4.5 et 5.2 confirme que le formulaire natif de modification d'entreprise prévoit, lorsque le thème actif est reconnu comme thème Iomad et que la capacité `block/iomad_company_admin:company_edit_appearance` est accordée :

- logo principal ;
- logo compact ;
- favicon ;
- CSS personnalisé ;
- couleur des titres ;
- couleur principale ;
- couleur des liens.

Le formulaire contrôle aussi la capacité de sélection du thème et conserve le thème affecté à l'entreprise. Les valeurs sont enregistrées par Iomad dans le contexte de la société. Il n'est donc pas nécessaire de créer des champs concurrents dans les réglages Project N.

## Résolution de l'entreprise active

Le thème ne choisit pas lui-même l'entreprise et ne construit pas une liste de sociétés. Il appelle l'API Iomad `get_my_companyid(context_system::instance(), false)`, qui tient compte de l'entreprise active dans la session et des règles Iomad.

Compatibilité des implémentations observées :

| Version | API | Table |
|---|---|---|
| Iomad 4.5 | classe globale `iomad` | `company` |
| Iomad 5.2 | `local_iomad\\iomad` | `local_iomad_companies` |

L'accès à la table est conditionné à sa présence. En dehors d'Iomad, Project N n'appelle aucune API Iomad et conserve le rendu Boost.

## Rendu des couleurs et du CSS

Le renderer Iomad Boost ajoute au document une feuille de styles propre à l'entreprise active. Project N reprend ce contrat de rendu dans son renderer, sans modifier Boost ni Iomad :

- `linkcolor` colore les liens ;
- `headingcolor` colore le fond de la barre de navigation ;
- `maincolor` colore le fond du corps de page et du tiroir de navigation ;
- `customcss` est ajouté après ces règles, comme dans Iomad Boost.

Le CSS et les fichiers de marque sont lus uniquement pour l'entreprise renvoyée par l'API Iomad. Aucun cache de thème partagé n'est alimenté avec les données d'une entreprise, afin d'éviter qu'une feuille de style ou une image d'une société soit réutilisée pour une autre.

## Sécurité et limites

- Les capacités et le choix d'entreprise restent gérés par Iomad.
- Le thème ne reçoit aucun identifiant d'entreprise depuis un paramètre URL.
- Les données d'une entreprise ne sont pas utilisées si Iomad ne renvoie pas d'entreprise active.
- Le CSS personnalisé est une fonction d'administration native Iomad ; son usage doit rester réservé aux personnes autorisées par Iomad.
- Project N lit aussi les fichiers natifs `logo{id}`, `logocompact{id}` et `favicon{id}` dans `core_admin`, puis laisse Boost reprendre la main lorsqu'une image propre à l'entreprise n'est pas définie. Le rendu effectif et le rechargement après changement d'entreprise doivent encore être validés en navigateur sur les quatre environnements Iomad 4.5 et 5.2.

## Tests automatisés

La suite PHPUnit couvre la composition CSS des quatre champs et l'absence de CSS lorsque les champs sont vides ou absents. Les tests d'intégration doivent confirmer en CI :

1. Moodle standard sans Iomad : aucune requête ni dépendance Iomad ;
2. Iomad 4.5 : table `company`, entreprise active A et B ;
3. Iomad 5.2 : table `local_iomad_companies`, entreprise active A et B ;
4. utilisateur rattaché à plusieurs entreprises : changement de société puis rechargement complet ;
5. administrateur plateforme sans entreprise active : aucun CSS d'entreprise ;
6. absence de fuite visuelle lors du changement de société.

Les tests navigateur et axe-core restent requis ; les tests PHPUnit seuls ne démontrent pas l'isolation en exécution.
