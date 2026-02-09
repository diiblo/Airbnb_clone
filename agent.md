# CONTEXTE AGENT : PROJET AIRBNB CLONE

Ce fichier sert de source de vérité pour tout Agent IA travaillant sur ce dépôt.
**Veuillez lire ce fichier avant de proposer des modifications architecturales ou d'infrastructure.**

---

## 1. IDENTITÉ DU PROJET
*   **Nom** : Airbnb Clone
*   **Type** : Monolithe Modulaire (Symfony Full Stack)
*   **Objectif** : Plateforme de réservation de logements (Clone Airbnb)
*   **État** : Développement Actif (Alpha/MVP)

## 2. STACK TECHNIQUE (Versions Strictes)
*   **Langage** : PHP 8.4 (Attributes, Readonly classes, New syntax)
*   **Framework** : Symfony 8.0 (Bleeding Edge)
*   **Base de Données** : PostgreSQL 16 (via Doctrine ORM)
*   **Cache & Session** : Redis 7 (via Symfony Cache/Session)
*   **Queue / Async** : RabbitMQ 3 (via Symfony Messenger)
*   **Frontend** : Twig + Symfony UX (Turbo, Stimulus) + AssetMapper (Pas de Webpack/Encore)
*   **Mailing** : Mailpit (Local SMTP dev tool)

## 3. INFRASTRUCTURE & ENVIRONNEMENT
Le projet est entièrement conteneurisé via Docker Compose.
**Ne JAMAIS suggérer d'installer PHP/Composer localement sur l'hôte. Tout doit passer par Docker.**

### Services Clés (docker-compose.yaml)
*   `php` : Serveur d'application (PHP-FPM ou Built-in Server)
*   `database` : PostgreSQL
*   `nginx` : Reverse Proxy
*   `messenger-worker` : Consommateur RabbitMQ pour les tâches asynchrones
*   `mailer` : Interface web pour voir les emails sortants (Port 8025)
*   `adminer` : Interface GUI pour la BDD (Port 8080)

## 4. COMMANDES OPÉRATIONNELLES (Makefile)
Utilisez TOUJOURS le `Makefile` pour interagir avec le projet. N'utilisez pas `php bin/console` directement sauf si vous êtes sûr d'être dans le conteneur.

| Action | Commande Make | Description |
| :--- | :--- | :--- |
| **Shell** | `make sh` | Accès au shell du conteneur PHP |
| **Démarrage** | `make up` | Lance la stack Docker en arrière-plan |
| **Arrêt** | `make down` | Arrête et supprime les conteneurs |
| **Redémarrage** | `make restart` | Redémarre tout |
| **Migration Création** | `make migrations` | Crée un fichier de migration (diff) |
| **Migration Exécution** | `make migrate` | Applique les migrations en BDD |
| **Fixtures** | `make fixtures` | Charge les fausses données |
| **Cache** | `make cache` | Vide le cache Symfony |
| **Créer Entité** | `make entity` | Lance le maker d'entité |
| **Créer Controller** | `make controller` | Lance le maker de contrôleur |
| **Logs** | `make logs` | Suit les logs du conteneur PHP |

## 5. CONVENTIONS DE CODE & ARCHITECTURE
*   **Strict Types** : `declare(strict_types=1);` obligatoire dans TOUS les fichiers PHP.
*   **Entités** : Utiliser les Attributs PHP 8 pour le mapping Doctrine.
*   **Injection de Dépendances** : Constructor Injection uniquement (pas de ServiceSubscriber ou ContainerAware).
*   **Frontend** :
    *   Utiliser **Tailwind CSS** (via CDN ou build process si présent).
    *   Utiliser **Stimulus** pour le comportement JS (pas de jQuery ou script inline).
    *   Utiliser **Turbo** pour la navigation SPA-like.

## 6. STRUCTURE DES RÉPERTOIRES IMPORTANTS
*   `/src/Entity` : Modèles de données (ORM)
*   `/src/Controller` : Logique HTTP (attributs `#[Route]`)
*   `/src/Repository` : Requêtes BDD personnalisées
*   `/templates` : Vues Twig (`base.html.twig` est le layout principal)
*   `/assets` : JS (controllers Stimulus) et CSS
*   `/config` : Configuration Symfony (packages, routes, services)
*   `/docker` : Configuration Docker (Nginx, PHP)

## 7. PRIORITÉS ACTUELLES (Pour l'IA)
1.  Maintenir la compatibilité PHP 8.4 / Symfony 8.0.
2.  Privilégier l'utilisation des composants Symfony natifs (UX, Messenger, Workflow).
3.  Sécuriser les données (Validation, Security Voters).
4.  Performance (N+1 queries, Cache, Async processing).
