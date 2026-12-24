# Intégration du module Parcelles & cultures

Module réalisé par Emna Cheikh, intégré le 21/12/2026 dans l'application commune qui contient déjà les modules de Sami (utilisateurs, équipements, maintenances) et d'Ons (conseils, alertes).

## 1. Situation de départ

| | Module Parcelles (branche `emna`) | Application commune (branche `main`) |
|---|---|---|
| Routes | `index.php?route=parcelles` | `/espace/...`, déclarées dans `app/routes.php` |
| Contrôleur de base | `Controller` | `GeneralController` |
| Session | `$_SESSION['user_id']` | `$_SESSION['user']` avec `nom_role` |
| Tables | `parcelle`, `culture`, `utilisateur` | `parcelles`, `cultures`, `utilisateurs` |
| Propriétaire | `parcelle.id_user` | parcelle → exploitation → agriculteur |
| Type de sol | texte dans `parcelle` | table `types_sol` |

## 2. Démarche

L'intégration est faite dans la branche `emna`, en plusieurs commits :

1. **Fusion** de `main` dans `emna` (commit de merge, 28 fichiers en conflit).
2. **Adaptation** du module à l'architecture commune.
3. **Raccordement** aux routes, aux menus et à la base.
4. **Tests** du module adaptés.
5. **Documentation**.

Pour suivre ces étapes :

```bash
git log --graph --oneline
git diff origin/main...emna --stat
```

### Résolution des conflits

| Fichiers | Choix |
|---|---|
| Contrôleurs, vues, `schema.sql`, documents de Sami et Ons | Version de `main`, reprise à l'identique lors de la fusion |
| Parcelles et cultures | Version de `emna` |
| Anciennes copies des autres modules dans `emna` | Retirées, consultables dans l'historique Git |
| `.gitignore` | Les deux versions réunies |

## 3. Adaptation du module

- `ParcelleController` et `CultureController` héritent de `ParcelleBaseController`, qui hérite de `GeneralController` : même session, mêmes rôles et même connexion PDO que les autres modules.
- `ParcelleApiController` reçoit les requêtes JSON. Il vérifie la connexion, le rôle et le jeton CSRF.
- Les vues utilisent les layouts communs (`Views/layout.php` et `Views/front/layout.php`).
- À la première parcelle d'un agriculteur, son exploitation est créée automatiquement.

| Rôle | Accès |
|---|---|
| Visiteur | Vitrine `/parcelles`, lecture seule |
| Agriculteur | Gestion de ses parcelles et cultures : `/espace/parcelles` |
| Administrateur | Toutes les parcelles, historique et restauration : `/espace/parcelles` |
| Conseiller | Consultation : `/espace/module?key=parcelles` |

## 4. Modifications dans les fichiers communs

Le code des modules de Sami et Ons n'est pas modifié. Seuls ces points de raccordement ont changé :

| Fichier | Modification |
|---|---|
| `app/routes.php` | Routes du module |
| `app/Views/partials/sidebar.php` | Lien vers `/espace/parcelles` |
| `app/Views/front/includes/navbar.php` et `modules.php` | Lien vers la vitrine `/parcelles` |
| `app/Controllers/DashboardController.php` | Redirection vers le module ; les parcelles supprimées ne sont plus affichées |
| `database/schema.sql` | Colonnes `nom_agriculteur`, `photo`, `date_suppression` dans `parcelles` ; 13 types de sol |
| `.gitignore` | Photos envoyées et fichiers locaux |

## 5. Base de données

- **Nouvelle installation** : importer `database/schema.sql`.
- **Base commune déjà installée** : exécuter une fois `database/migrations/2026-12-21-integration-parcelles.sql`. Les données existantes sont conservées. Sans cette migration, la page Parcelles et le tableau de bord ne peuvent pas lire les parcelles.
- **Données de démonstration** (facultatif) : `database/seeds/parcelles-demo.sql`.

En l'absence de `app/config/config.php`, l'application utilise automatiquement
`app/config/config.example.php`, avec les paramètres de développement XAMPP. Pour
personnaliser la connexion, copiez le fichier d'exemple puis modifiez les identifiants :

```bat
copy app\config\config.example.php app\config\config.php
```

## 6. Vérification

```bash
php tests/parcelle_entity_test.php        # contrôle de saisie et règles métier
php tests/parcelle_soft_delete_test.php   # suppression logique (base avec données, transaction annulée)
```

Scénarios vérifiés sur Apache et MariaDB avec les trois rôles :

- parcelles : création avec photo, modification, suppression logique, restauration ;
- cultures : création, modification, suppression, une seule culture en cours par parcelle ;
- droits : accès refusé à un autre agriculteur, au conseiller et au visiteur ;
- autres modules : connexion, ajout d'un équipement, publication d'un conseil, affichage des pages utilisateurs et modération.

## 7. Limites connues

- `tests/smoke.php`, présent dans `main`, échoue car il utilise les classes `Router` et `Module`, absentes de `main`.
- Un agriculteur qui possède une exploitation ne peut pas être supprimé par l'administrateur : la clé étrangère `exploitations.id_agriculteur` l'empêche.
- Irrigation, marketplace et déchets restent en consultation, comme dans `main`.
