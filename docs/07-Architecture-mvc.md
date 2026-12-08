# Architecture MVC — Smart Auto-École

## 1. Présentation générale

**Smart Auto-École** est une application web de gestion d'une auto-école, développée en PHP 8 orienté objet, avec une architecture MVC (Model - View - Controller).

L'objectif de cette architecture est de séparer les responsabilités de l'application afin de faciliter :

- La maintenance du code.
- La réutilisation des composants.
- L'évolution des fonctionnalités.
- La gestion des erreurs.
- La sécurité des données.
- La collaboration et les tests.

### Technologies utilisées

| Technologie        | Utilisation                                       |
| ------------------ | ------------------------------------------------- |
| PHP 8              | Langage backend orienté objet                     |
| MySQL 8            | Système de gestion de base de données             |
| PDO                | Connexion et interactions avec la base de données |
| HTML5              | Structure des pages                               |
| CSS3               | Mise en forme et responsive design                |
| JavaScript Vanilla | Interactions côté client                          |
| Apache             | Serveur web                                       |
| mod_rewrite        | Réécriture des URL et routage                     |

---

## 2. Principe de l'architecture MVC

L'architecture MVC repose sur trois composants principaux :

### 2.1 Model (Modèle)

Le Model représente la couche responsable de la gestion des données et de la communication avec la base de données.

Ses responsabilités :

- Exécuter les requêtes SQL.
- Récupérer les données.
- Ajouter, modifier et supprimer les enregistrements.
- Appliquer les opérations liées aux données.
- Centraliser les interactions avec la base de données.

Exemples de modèles dans le projet :

- `User.php`
- `Candidat.php`
- `Contrat.php`
- `Vehicule.php`
- `Seance.php`
- `Participation.php`
- `Payment.php`
- `Finance.php`

**Règle :** les requêtes SQL et les opérations d'accès aux données doivent être centralisées dans les modèles, et non directement dans les vues.

### 2.2 View (Vue)

La View représente la couche responsable de l'affichage et de l'interface utilisateur.

Ses responsabilités :

- Afficher les données transmises par le contrôleur.
- Présenter les formulaires.
- Afficher les tableaux et les listes.
- Afficher les notifications.
- Gérer la structure HTML des pages.

Exemples :

- `app/Views/candidats/index.php`
- `app/Views/candidats/create.php`
- `app/Views/planning/index.php`
- `app/Views/contrats/show.php`

**Règle :** les vues ne doivent pas contenir de requêtes SQL ni de logique métier complexe.

### 2.3 Controller (Contrôleur)

Le Controller représente la couche intermédiaire entre les modèles et les vues.

Ses responsabilités :

- Recevoir les requêtes HTTP.
- Vérifier les paramètres reçus.
- Contrôler les permissions d'accès.
- Valider les données.
- Appeler les méthodes des modèles.
- Préparer les données destinées aux vues.
- Gérer les redirections et les notifications.

Exemples :

- `CandidatController.php`
- `ContractController.php`
- `PlanningController.php`
- `PaymentController.php`
- `FinanceController.php`

**Règle :** le contrôleur coordonne le traitement, mais ne doit pas concentrer toutes les requêtes SQL ni le code HTML.

---

## 3. Structure générale du projet

La structure logique du projet est organisée autour des dossiers suivants :

```text
smart-auto-ecole/
│
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── CandidatController.php
│   │   ├── EmployeeController.php
│   │   ├── VehicleController.php
│   │   ├── ContractController.php
│   │   ├── PaymentController.php
│   │   ├── FinanceController.php
│   │   ├── PlanningController.php
│   │   └── ...
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Candidat.php
│   │   ├── Contrat.php
│   │   ├── Vehicule.php
│   │   ├── Seance.php
│   │   ├── Participation.php
│   │   ├── Payment.php
│   │   └── Finance.php
│   │
│   ├── Views/
│   │   ├── layouts/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── candidats/
│   │   ├── employees/
│   │   ├── vehicles/
│   │   ├── contrats/
│   │   ├── payments/
│   │   ├── planning/
│   │   ├── exams/
│   │   ├── finance/
│   │   ├── profile/
│   │   └── settings/
│   │
│   ├── Core/
│   │   ├── Database.php
│   │   ├── Router.php
│   │   └── ...
│   │
│   └── Helpers/
│       ├── ...
│
├── config/
│   └── database.php
│
├── public/
│   ├── index.php
│   ├── .htaccess
│   ├── css/
│   ├── js/
│   ├── images/
│   └── uploads/
│
├── routes/
│   └── web.php
│
├── docs/
│
├── README.md
└── GUIDE_INSTALLATION.md
```

_Remarque : cette structure représente l'organisation logique de référence. Les noms et emplacements exacts doivent correspondre aux fichiers réellement présents dans le dépôt._

---

## 4. Fonctionnement du Front Controller

Le projet utilise le principe du **Front Controller**.

Toutes les requêtes destinées à l'application passent par un point d'entrée central : `public/index.php`.

Ce mécanisme permet de centraliser :

- L'initialisation de l'application.
- Le chargement des dépendances.
- La configuration des routes.
- La gestion des contrôleurs.
- Le traitement des erreurs.

### Cycle de traitement d'une requête

1. L'utilisateur accède à une URL.
2. Apache reçoit la requête HTTP.
3. Le fichier `.htaccess` redirige la requête vers `public/index.php`.
4. Le Front Controller initialise l'application.
5. Le Router identifie la route demandée.
6. Le Router appelle le contrôleur et la méthode correspondants.
7. Le contrôleur vérifie les données et les autorisations.
8. Le contrôleur appelle le modèle nécessaire.
9. Le modèle communique avec MySQL via PDO.
10. Le contrôleur transmet les données à la vue.
11. La vue génère le contenu HTML retourné au navigateur.

### Schéma du fonctionnement

```text
             UTILISATEUR
                  |
                  v
             Requête HTTP
                  |
                  v
              APACHE
                  |
                  v
              .htaccess
                  |
                  v
          public/index.php
             FRONT CONTROLLER
                  |
                  v
                ROUTER
                  |
                  v
             CONTROLLER
              /       \
             v         v
           MODEL     VALIDATION
             |
             v
          DATABASE
             |
             v
          Résultats
             |
             v
          CONTROLLER
             |
             v
             VIEW
             |
             v
        Réponse HTML
             |
             v
          NAVIGATEUR
```

---

## 5. Gestion des routes

Le routage permet d'associer une URL à une action précise d'un contrôleur.

Les routes sont centralisées dans le système de routage du projet.

Exemples conceptuels :

| Méthode HTTP | Route                    | Contrôleur         | Action |
| ------------ | ------------------------ | ------------------ | ------ |
| GET          | `/candidats`             | CandidatController | index  |
| GET          | `/candidats/create`      | CandidatController | create |
| POST         | `/candidats/store`       | CandidatController | store  |
| GET          | `/candidats/edit/{id}`   | CandidatController | edit   |
| POST         | `/candidats/update/{id}` | CandidatController | update |
| POST         | `/candidats/delete/{id}` | CandidatController | delete |
| GET          | `/planning`              | PlanningController | index  |
| GET          | `/payments`              | PaymentController  | index  |

Les méthodes HTTP sont utilisées selon la nature de l'opération :

- **GET** : consulter une page ou récupérer des informations.
- **POST** : envoyer des données ou effectuer une opération de modification.

Les actions sensibles, notamment la suppression, ne doivent pas être exécutées par une simple requête GET.

---

## 6. Connexion à la base de données avec PDO

La connexion à MySQL est centralisée à travers une classe de gestion de base de données.

PDO est utilisé pour :

- Établir la connexion à MySQL.
- Exécuter les requêtes SQL.
- Utiliser les requêtes préparées.
- Récupérer les résultats.
- Gérer les exceptions liées à la base de données.

### Exemple conceptuel

```php
class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = "mysql:host=localhost;dbname=smart_auto_ecole;charset=utf8mb4";

            self::$connection = new PDO(
                $dsn,
                DB_USER,
                DB_PASSWORD,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        }

        return self::$connection;
    }
}
```

_Ce code est un exemple illustratif. Il ne remplace pas l'implémentation réelle de la classe Database du projet._

---

## 7. Organisation des opérations CRUD

Les opérations CRUD suivent une organisation cohérente dans les différents modules.

| Opération          | Contrôleur | Modèle                   | Vue          |
| ------------------ | ---------- | ------------------------ | ------------ |
| Affichage          | `index()`  | Récupération des données | `index.php`  |
| Formulaire d'ajout | `create()` | —                        | `create.php` |
| Enregistrement     | `store()`  | `create()`               | Redirection  |
| Modification       | `edit()`   | Recherche par ID         | `edit.php`   |
| Mise à jour        | `update()` | `update()`               | Redirection  |
| Suppression        | `delete()` | `delete()`               | Redirection  |

Cette convention permet de rendre le code plus prévisible et plus facile à maintenir.

---

## 8. Gestion de l'authentification et des autorisations

L'application utilise un système d'authentification avec gestion des rôles.

Les principaux rôles fonctionnels sont :

- Directeur
- Secrétaire
- Moniteur
- Candidat

Après authentification, l'accès aux fonctionnalités dépend du rôle de l'utilisateur.

### Principes appliqués

- Vérification de la session utilisateur.
- Protection des pages nécessitant une authentification.
- Contrôle des permissions côté serveur.
- Affichage d'une navigation adaptée au rôle.
- Protection des données personnelles.
- Vérification des opérations sensibles dans les contrôleurs.

**Important :** masquer un bouton dans l'interface ne constitue pas une protection suffisante. Chaque opération doit également vérifier les autorisations côté serveur.

---

## 9. Gestion des erreurs et des notifications

L'application utilise un mécanisme centralisé pour faciliter le traitement des erreurs et informer l'utilisateur.

### Notifications Flash

Les notifications Flash permettent d'afficher des messages temporaires après une opération :

- Succès.
- Erreur.
- Avertissement.
- Information.

Exemples :

- Candidat ajouté avec succès.
- Paiement enregistré.
- Véhicule modifié.
- Erreur lors de la suppression.

### Gestion des erreurs

Les exceptions permettent d'intercepter les erreurs et d'éviter l'affichage de détails techniques sensibles à l'utilisateur final.

Les informations techniques utiles au diagnostic peuvent être enregistrées dans les journaux de l'application.

---

## 10. Organisation des responsabilités

Pour préserver la qualité de l'architecture, chaque couche doit respecter son rôle.

| Couche     | Responsabilité                                    | À éviter                        |
| ---------- | ------------------------------------------------- | ------------------------------- |
| Model      | Accès aux données et opérations liées aux données | HTML et affichage               |
| View       | Présentation des informations                     | SQL et logique métier complexe  |
| Controller | Coordination, validation et permissions           | Gros blocs HTML et SQL dispersé |
| Router     | Association URL / contrôleur / action             | Logique métier                  |
| Database   | Gestion de la connexion PDO                       | Gestion de l'interface          |

---

## 11. Bonnes pratiques de développement

Les règles suivantes servent de référence pour les évolutions du projet :

1. Respecter la séparation MVC.
2. Utiliser PDO et les requêtes préparées.
3. Éviter de dupliquer le code.
4. Centraliser les routes.
5. Utiliser des noms de méthodes cohérents.
6. Valider les données côté serveur.
7. Échapper les données affichées avec `htmlspecialchars()`.
8. Vérifier les permissions avant chaque opération sensible.
9. Utiliser les notifications Flash pour les retours utilisateur.
10. Documenter les méthodes complexes.
11. Éviter les fichiers trop volumineux.
12. Tester les fonctionnalités après chaque modification.

---

## 12. Évolutions architecturales possibles

L'architecture actuelle constitue une base pour faire évoluer progressivement l'application.

Les améliorations envisageables sont :

- Ajouter une couche Services pour isoler certaines règles métier complexes.
- Ajouter une couche Middleware pour centraliser l'authentification et les autorisations.
- Renforcer la validation des données avec des composants dédiés.
- Mettre en place une protection CSRF.
- Ajouter des tests unitaires et fonctionnels.
- Centraliser davantage la journalisation.
- Préparer une API REST si une application mobile est envisagée.

Ces améliorations sont des pistes d'évolution et ne doivent pas être considérées comme déjà implémentées.

---

## 13. Conclusion

L'architecture MVC de Smart Auto-École permet de structurer l'application en séparant la gestion des données, le traitement des requêtes et l'affichage.

L'utilisation d'un Front Controller, d'un système de routage centralisé et de PDO contribue à rendre l'application plus organisée, maintenable et évolutive.

Cette organisation constitue la base technique des différents modules de gestion de l'auto-école.
