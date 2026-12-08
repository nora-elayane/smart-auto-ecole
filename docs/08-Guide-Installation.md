# 🚀 Guide d'installation — Smart Auto-École

**Version :** 1.0  
**Projet :** Smart Auto-École  
**Technologies :** PHP 8, MySQL 8, Apache, HTML5, CSS3, JavaScript Vanilla

---

## 📑 Sommaire

1. [Présentation](#-1-présentation)
2. [Prérequis](#-2-prérequis)
3. [Récupération du projet](#-3-récupération-du-projet)
4. [Configuration du serveur local](#-4-configuration-du-serveur-local)
5. [Création de la base de données](#-5-création-de-la-base-de-données)
6. [Configuration de la connexion](#-6-configuration-de-la-connexion-à-la-base-de-données)
7. [Configuration de l'application](#-7-configuration-de-lapplication)
8. [Démarrage de l'application](#-8-démarrage-de-lapplication)
9. [Configuration initiale](#-9-configuration-initiale)
10. [Dépannage](#-10-dépannage)
11. [Conseils de sécurité](#-11-conseils-de-sécurité)

---

## 1. Présentation

Ce document décrit les étapes nécessaires pour installer et exécuter **Smart Auto-École** dans un environnement de développement local.

Smart Auto-École est une application web de gestion d'auto-école développée avec :

- PHP 8 et programmation orientée objet.
- MySQL 8.
- HTML5 et CSS3.
- JavaScript Vanilla.
- Architecture MVC.
- PDO pour l'accès à la base de données.
- Apache avec le module `mod_rewrite`.

L'installation peut être réalisée avec XAMPP, Laragon, WAMP ou un environnement équivalent.

---

## 2. Prérequis

Avant de commencer, vérifier que les logiciels suivants sont installés :

| Logiciel   | Version recommandée | Utilisation                   |
| ---------- | ------------------- | ----------------------------- |
| PHP        | 8.0 ou supérieure   | Exécution du code PHP         |
| MySQL      | 8.0                 | Gestion de la base de données |
| Apache     | Version compatible  | Serveur web                   |
| phpMyAdmin | Version compatible  | Administration de MySQL       |
| Git        | Facultatif          | Récupération du projet        |
| Navigateur | Version récente     | Accès à l'application         |

### Extensions PHP

Vérifier que les extensions suivantes sont activées dans la configuration PHP :

- `pdo`
- `pdo_mysql`
- `mysqli`
- `fileinfo`
- `mbstring`
- `openssl`

L'extension `pdo_mysql` est particulièrement importante pour la connexion à la base de données avec PDO.

---

## 3. Récupération du projet

### Méthode 1 — Avec Git

Ouvrir un terminal et exécuter :

```bash
git clone https://github.com/nora-elayane/smart-auto-ecole.git
```

Le projet sera téléchargé dans le dossier :

```text
smart-auto-ecole/
```

### Méthode 2 — Téléchargement ZIP

1. Accéder au dépôt GitHub du projet.
2. Cliquer sur le bouton **Code**.
3. Sélectionner **Download ZIP**.
4. Extraire l'archive.
5. Renommer le dossier en `smart-auto-ecole` si nécessaire.

### Emplacement du projet

Avec XAMPP, placer le dossier dans :

```text
C:\xampp\htdocs\smart-auto-ecole
```

Avec Laragon, placer le dossier dans :

```text
C:\laragon\www\smart-auto-ecole
```

---

## 4. Configuration du serveur local

### 4.1. Démarrer Apache et MySQL

Ouvrir le panneau de contrôle XAMPP ou Laragon.

Démarrer les services :

- Apache
- MySQL

Vérifier que les deux services fonctionnent correctement.

### 4.2. Activer mod_rewrite

L'application utilise des URLs propres grâce au module Apache `mod_rewrite`.

Dans XAMPP :

1. Ouvrir le fichier `httpd.conf`.
2. Rechercher la ligne :

```apache
#LoadModule rewrite_module modules/mod_rewrite.so
```

3. Supprimer le caractère `#` si le module est désactivé :

```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

4. Rechercher la configuration du répertoire `htdocs`.
5. Vérifier que `AllowOverride All` est autorisé :

```apache
<Directory "C:/xampp/htdocs">
    AllowOverride All
    Require all granted
</Directory>
```

6. Enregistrer les modifications.
7. Redémarrer Apache.

**Remarque :** le fichier `.htaccess` du projet doit être présent et les règles de réécriture doivent correspondre à l'organisation réelle du dossier `public/`.

---

## 5. Création de la base de données

### 5.1. Accéder à phpMyAdmin

Ouvrir le navigateur et accéder à :

```text
http://localhost/phpmyadmin
```

### 5.2. Créer la base de données

1. Cliquer sur **Nouvelle base de données**.
2. Saisir le nom :

```text
smart_auto_ecole
```

3. Choisir l'interclassement `utf8mb4_unicode_ci` si disponible.
4. Cliquer sur **Créer**.

### 5.3. Importer le script SQL

1. Sélectionner la base `smart_auto_ecole`.
2. Ouvrir l'onglet **Importer**.
3. Sélectionner le fichier SQL principal fourni dans le dossier `database/`.
4. Cliquer sur **Importer** ou **Exécuter**.

Le script principal doit créer les tables et les relations nécessaires au fonctionnement de l'application.

### 5.4. Exécuter les scripts complémentaires

Si le dépôt contient des scripts de migration séparés, les exécuter après l'importation du script principal.

Exemples de scripts mentionnés dans le projet :

- `alters.sql`
- `planning_fix.sql`
- `finance.sql`

**Important :** exécuter uniquement les migrations qui ne sont pas déjà intégrées dans le script SQL principal. Vérifier le contenu des fichiers avant leur exécution afin d'éviter les doublons ou les erreurs de structure.

### 5.5. Vérifier les tables

Après l'importation, vérifier la présence des principales tables :

- `role`
- `utilisateur`
- `categorie`
- `contrat`
- `paiement`
- `depense`
- `seance`
- `participation`
- `examen`
- `vehicule`
- `school_info`

La liste exacte doit correspondre au script SQL fourni avec la version installée.

---

## 6. Configuration de la connexion à la base de données

Ouvrir le fichier de configuration de la base de données dans le dossier `config/`.

Selon l'organisation du projet, les paramètres peuvent se trouver dans un fichier comme `database.php` ou dans un fichier de configuration équivalent.

Vérifier les informations suivantes :

| Paramètre         | Valeur locale indicative                          |
| ----------------- | ------------------------------------------------- |
| Hôte              | `localhost`                                       |
| Port              | `3306`                                            |
| Nom de la base    | `smart_auto_ecole`                                |
| Utilisateur MySQL | `root`                                            |
| Mot de passe      | Vide par défaut sur certaines installations XAMPP |

Exemple de configuration PDO :

```php
<?php

$host = 'localhost';
$dbname = 'smart_auto_ecole';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    die("Erreur de connexion à la base de données.");
}
```

**Attention :** cet exemple est fourni à titre indicatif. Conserver la structure et les noms de variables déjà utilisés dans le projet. Ne pas remplacer directement le fichier existant sans vérifier son contenu.

---

## 7. Configuration de l'application

### 7.1. Vérifier BASE_URL

Ouvrir le fichier de configuration de l'application dans le dossier `config/`.

Vérifier que `BASE_URL` correspond à l'emplacement réel du projet.

Exemple avec XAMPP :

```php
define('BASE_URL', '/smart-auto-ecole/public');
```

L'URL dépend du nom du dossier et de la configuration du serveur.

### 7.2. Vérifier le Front Controller

Le point d'entrée de l'application est :

```text
public/index.php
```

Il reçoit les requêtes, identifie la route demandée et transmet l'exécution au contrôleur correspondant via la table de dispatch centralisée.

### 7.3. Vérifier le dossier uploads

Le dossier suivant doit être accessible en écriture par le serveur web :

```text
public/uploads/
```

Il est utilisé notamment pour les photos de profil et le logo de l'auto-école.

Vérifier que les permissions permettent au serveur de créer et de gérer les fichiers.

---

## 8. Démarrage de l'application

Après avoir terminé la configuration :

1. Démarrer Apache.
2. Démarrer MySQL.
3. Vérifier la connexion à la base de données.
4. Ouvrir un navigateur.
5. Accéder à l'adresse suivante :

```text
http://localhost/smart-auto-ecole/public/
```

Si la configuration est correcte, la page d'authentification de Smart Auto-École doit s'afficher.

---

## 9. Configuration initiale

Après la première ouverture de l'application, effectuer les opérations suivantes avec un compte directeur disposant des autorisations nécessaires.

### 9.1. Informations de l'auto-école

Accéder à la page **Paramètres** et renseigner :

- Nom de l'auto-école.
- Représentant légal.
- Numéro d'autorisation.
- Numéro de registre.
- Numéro de patente.
- Registre de commerce (RC).
- Adresse.
- Téléphone et coordonnées.
- Logo de l'établissement.

Ces informations sont utilisées dans les documents administratifs et les reçus imprimables.

### 9.2. Catégories de permis

Créer les catégories de permis utilisées par l'auto-école et renseigner les tarifs de base correspondants.

Ces catégories sont nécessaires à la création des contrats.

### 9.3. Vérification des modules

Vérifier le fonctionnement des principaux modules :

- Gestion des candidats.
- Gestion des employés.
- Gestion des véhicules.
- Gestion des contrats.
- Paiements et dépenses.
- Séances et planning.
- Examens.
- Dashboard.
- Paramètres.

---

## 10. Dépannage

### Problème 1 — Erreur de connexion à MySQL

**Symptômes :**

- Message indiquant que la connexion à la base de données a échoué.
- Erreur PDO.

**Solutions :**

1. Vérifier que MySQL est démarré.
2. Vérifier le nom de la base de données.
3. Vérifier le nom d'utilisateur et le mot de passe.
4. Vérifier que l'extension `pdo_mysql` est activée.
5. Vérifier le port MySQL utilisé.

### Problème 2 — Erreur 404 ou URL introuvable

**Solutions :**

1. Vérifier que le projet se trouve dans le bon dossier.
2. Vérifier la valeur de `BASE_URL`.
3. Vérifier que `mod_rewrite` est activé.
4. Vérifier la présence du fichier `.htaccess`.
5. Vérifier les règles de routing dans le Front Controller.

### Problème 3 — Page blanche

**Solutions :**

1. Vérifier les erreurs PHP dans les logs Apache.
2. Consulter les fichiers de journalisation du projet.
3. Vérifier les erreurs de syntaxe PHP.
4. Vérifier les chemins des fichiers inclus avec `require_once`.
5. Vérifier les noms des classes et des méthodes appelées.

Ne pas afficher les erreurs techniques détaillées en production.

### Problème 4 — Images ou fichiers non accessibles

**Solutions :**

1. Vérifier la présence du dossier `public/uploads/`.
2. Vérifier les permissions d'écriture.
3. Vérifier les chemins des fichiers.
4. Vérifier la taille et le format des images.
5. Vérifier que le serveur web peut accéder aux fichiers.

### Problème 5 — Erreur lors de l'importation SQL

**Solutions :**

1. Vérifier la version de MySQL.
2. Vérifier que la base de données a été créée.
3. Vérifier l'encodage du fichier SQL.
4. Vérifier que les tables ne sont pas déjà présentes.
5. Exécuter les migrations dans l'ordre prévu.

---

## 11. Conseils de sécurité

Pour toute installation destinée à un environnement de production :

- Utiliser un compte MySQL dédié avec des permissions limitées.
- Ne pas conserver les identifiants de production dans un dépôt Git public.
- Désactiver le mode DEBUG.
- Ne pas afficher les erreurs SQL aux utilisateurs.
- Activer HTTPS.
- Mettre en place une protection CSRF.
- Vérifier les permissions des dossiers et fichiers.
- Sécuriser le dossier de stockage des fichiers téléversés.
- Effectuer régulièrement des sauvegardes de la base de données.
- Tester les autorisations de chaque rôle.
- Maintenir PHP, MySQL et Apache à jour.

---

## ✅ Installation terminée

Smart Auto-École est maintenant prêt à être exécuté dans l'environnement local configuré.

Pour commencer à utiliser l'application, se connecter avec un compte disposant des autorisations nécessaires, puis compléter les informations de l'auto-école et les catégories de permis.

**Smart Auto-École — Version 1.0**

_Guide d'installation et de configuration._

---

**Auteur :** Nora Elayane  
**Projet :** Smart Auto-École  
**Licence :** MIT
