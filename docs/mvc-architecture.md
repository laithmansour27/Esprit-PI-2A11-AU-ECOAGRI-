# Architecture MVC ECOAGRI

## Flux d'une requête

1. Le navigateur appelle `public/index.php`.
2. `app/bootstrap.php` charge la configuration, les helpers, l'autoload et la session.
3. `Router` associe la méthode HTTP et le chemin à un contrôleur.
4. Le contrôleur vérifie l'authentification, le rôle et les données entrantes.
5. Le modèle réalise les opérations SQL avec PDO et des requêtes préparées.
6. Le contrôleur transmet les données à une vue.
7. La vue affiche les données dans `front/layout.php` ou `private/layout.php`.

## Front Office et espace privé

Le Front Office (`Views/front`) ne nécessite pas de session authentifiée pour les pages publiques. L'espace privé (`Views/private`) est un layout partagé. Le menu et les données disponibles dépendent du rôle : administrateur, agriculteur ou conseiller.

La séparation de sécurité est faite côté contrôleur avec `Auth::requireRole()` et `Module::available()`. Le filtrage du menu n'est qu'une aide de navigation.

## Règles MVC appliquées

- Aucun SQL dans les contrôleurs ou les vues.
- Aucun appel direct à `Auth` ou `Session` dans les vues ; les données communes (`user`, `csrfToken`) sont préparées par `Controller::render()`.
- Les vues ne construisent pas des URL à la main : utiliser `url()` ou `route_url()`.
- Les actions qui modifient des données utilisent POST et une protection CSRF.
- Les modèles possèdent les requêtes PDO ; les contrôleurs valident les entrées et choisissent la réponse.
