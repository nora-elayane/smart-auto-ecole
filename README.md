# 🚗 Smart Auto-École

![PHP](https://img.shields.io/badge/PHP-8-blue)
![MySQL](https://img.shields.io/badge/MySQL-8-orange)
![Architecture](https://img.shields.io/badge/Architecture-MVC-success)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-yellow)
![Status](https://img.shields.io/badge/Status-Completed-brightgreen)
![Version](https://img.shields.io/badge/Version-1.0-blue)
![License](https://img.shields.io/badge/License-MIT-green)

**Smart Auto-École** est une application web de gestion d'auto-école développée avec **PHP 8, MySQL 8, HTML5, CSS3 et JavaScript Vanilla**, sans framework.

L'application repose sur une architecture **MVC**, la programmation orientée objet (POO), PDO et un Front Controller avec une table de dispatch centralisée.

Elle permet de centraliser la gestion administrative, financière et pédagogique d'une auto-école : utilisateurs, candidats, employés, véhicules, contrats, paiements, dépenses, séances, planning, examens et documents administratifs.

L'application propose une interface adaptée aux différents profils : directeur, secrétaire, moniteur et candidat.

> ✅ **Projet réalisé — Version 1.0.** Les principaux modules fonctionnels sont développés et intégrés. Le projet est prêt pour une utilisation dans son environnement prévu, avec des possibilités d'évolution et d'amélioration dans de futures versions.

---

## 📑 Sommaire

1. [Objectifs](#-objectifs)
2. [Fonctionnalités](#-fonctionnalités)
3. [Règles métier](#-règles-métier)
4. [Rôles et permissions](#-rôles-et-permissions)
5. [Interface et expérience utilisateur](#-interface-et-expérience-utilisateur)
6. [Architecture et routing](#-architecture-et-routing)
7. [Base de données](#-base-de-données)
8. [Technologies](#-technologies)
9. [Structure du projet](#-structure-du-projet)
10. [Installation](#-installation)
11. [Sécurité](#-sécurité)
12. [Documentation](#-documentation)
13. [Évolutions futures](#-évolutions-futures)
14. [État du projet](#-état-du-projet)
15. [Auteur](#-auteur)
16. [Licence](#-licence)

---

## 🎯 Objectifs

- Digitaliser et centraliser la gestion d'une auto-école.
- Simplifier le suivi administratif des candidats et des employés.
- Gérer les contrats, les paiements et les dépenses.
- Organiser les séances de code et de conduite.
- Suivre les examens et la progression des candidats.
- Fournir des tableaux de bord adaptés à chaque rôle.
- Automatiser certaines règles métier et réduire les erreurs de gestion.
- Mettre en pratique PHP orienté objet, MVC et PDO dans une application structurée, maintenable et responsive.

---

## ✨ Fonctionnalités

### 🔐 1. Authentification et autorisations — UC01

- [x] Authentification et déconnexion.
- [x] Gestion des sessions utilisateur.
- [x] Contrôle d'accès basé sur les rôles (RBAC).
- [x] Vérification des autorisations côté serveur avec `authorize()`.
- [x] Interface et sidebar adaptées au rôle connecté.

### 👥 2. Gestion des utilisateurs — UC02

- [x] Gestion des comptes utilisateurs et des rôles.
- [x] Création et modification des comptes via les modules concernés.
- [x] Gestion des statuts.
- [x] Activation, archivage et suppression selon les opérations autorisées.
- [x] Gestion des accès selon les permissions.

### 👨‍🎓 3. Gestion des candidats — UC03

- [x] Liste et consultation des candidats.
- [x] Création et modification des dossiers.
- [x] Attribution automatique du rôle candidat.
- [x] Archivage et réactivation.
- [x] Suppression définitive.
- [x] Gestion des photos de profil avec prévisualisation.
- [x] Validation des formulaires.
- [x] Notifications Flash et Toasts.
- [x] Fiche détaillée du candidat.
- [x] Historique des contrats et documents administratifs.

### 👥 4. Gestion des employés — UC04

Gestion des secrétaires et des moniteurs.

- [x] Liste et consultation des employés.
- [x] Création, modification et suppression.
- [x] Gestion des rôles et des statuts.
- [x] Archivage et activation.
- [x] Gestion des photos de profil.
- [x] Contrôle des accès selon le rôle.

### 🚗 5. Gestion des véhicules — UC05

- [x] CRUD complet des véhicules.
- [x] Gestion des états : Disponible, Maintenance et En panne.
- [x] Validation des données.
- [x] Gestion des erreurs PDO.
- [x] Affichage des badges d'état et notifications.
- [x] Suivi des dates d'assurance.
- [x] Suivi des dates de visite technique.
- [x] Alertes sur le tableau de bord.

### 📄 6. Gestion des contrats — UC06

- [x] Création, consultation, modification et suppression des contrats.
- [x] Relation entre les contrats et les candidats.
- [x] Gestion du numéro d'enregistrement `num_enregistrement`.
- [x] Affichage détaillé des informations du contrat.
- [x] Suivi des informations financières.
- [x] Récupération des informations de l'auto-école et du véhicule.
- [x] Navigation entre la fiche candidat et ses contrats.
- [x] Passage automatique du contrat à l'état « Terminé » lorsque le candidat réussit le code et la conduite.

### 💰 7. Paiements et finances — UC07

**Gestion des paiements**

- [x] Enregistrement des paiements.
- [x] Calcul du total payé et du solde restant.
- [x] Barre de progression des paiements.
- [x] Gestion des modes de paiement.
- [x] Références uniques pour les opérations.
- [x] Reçu de paiement imprimable avec logo.
- [x] Consultation des paiements et reçus par le candidat.

**Gestion des impayés**

- [x] Liste des contrats non soldés.
- [x] Affichage de la progression de paiement.
- [x] Encaissement depuis la liste des impayés.
- [x] Préremplissage des informations du contrat.

**Gestion des dépenses**

- [x] Enregistrement des dépenses de l'auto-école.
- [x] Modification et suppression des dépenses.
- [x] Catégorisation des dépenses à l'aide d'un ENUM.

Catégories disponibles :

- Carburant
- Entretien véhicule
- Assurance
- Salaires
- Loyer
- Électricité / Eau
- Internet / Téléphone
- Fournitures
- Frais d'examen
- Impôts et taxes
- Marketing
- Autre

**Suivi financier**

- [x] Bilan financier par période : mois en cours, mois précédent, année et totalité.
- [x] Calcul des encaissements.
- [x] Calcul des dépenses.
- [x] Calcul du résultat net.
- [x] Calcul du reste à encaisser.
- [x] Graphique des encaissements et dépenses sur six mois.
- [x] Répartition des dépenses par catégorie.
- [x] Reçus imprimables avec les informations de l'auto-école.

### 📅 8. Gestion des séances et du planning — UC08 / UC09 / UC10

**UC08 — Planification des séances**

- [x] Création et modification des séances.
- [x] Gestion des séances de Code et de Conduite.
- [x] Affectation des moniteurs.
- [x] Affectation des véhicules disponibles pour les séances de conduite.
- [x] Association de plusieurs candidats à une séance.
- [x] Filtrage des candidats selon leur catégorie de permis.
- [x] Recherche instantanée des candidats.
- [x] Détection des conflits de réservation des moniteurs et des véhicules.
- [x] Modification des séances tant qu'elles ne sont pas réalisées.

**UC09 — Consultation du planning**

- [x] Calendrier hebdomadaire interactif.
- [x] Vue liste des séances.
- [x] Distinction visuelle entre Code et Conduite.
- [x] Consultation détaillée des séances.
- [x] Statistiques du planning.
- [x] Affichage adapté au rôle :
  - Directeur et secrétaire : toutes les séances.
  - Moniteur : ses propres séances.
  - Candidat : ses propres séances.

**UC10 — Validation des séances**

- [x] Validation des séances par le moniteur affecté.
- [x] Gestion des présences : En attente, Présent et Absent.
- [x] Ajout de remarques individuelles.
- [x] Validation officielle de la séance.
- [x] Verrouillage des séances réalisées.
- [x] Suppression d'une séance avec ses participations dans une transaction.

### 📝 9. Gestion des examens — UC11 / UC12

**UC11 — Planification des examens**

- [x] Planification des examens de Code et de Conduite.
- [x] Sélection des candidats parmi les contrats en cours.
- [x] Calcul automatique du numéro de tentative.
- [x] Reprogrammation des examens.
- [x] Suppression des examens tant qu'aucun résultat n'est saisi.
- [x] Saisie du résultat après la date de l'examen.
- [x] Correction des résultats.

**UC12 — Consultation des examens**

- [x] Consultation des examens selon le rôle.
- [x] Gestion : consultation de tous les examens.
- [x] Moniteur : consultation des examens de ses candidats.
- [x] Candidat : consultation de son propre parcours.
- [x] Suivi de la progression Code / Conduite.
- [x] Statistiques des examens.
- [x] Filtres par type et statut.
- [x] Recherche des examens.

### 📊 10. Tableau de bord — UC13

- [x] Dashboard basé sur les données réelles.
- [x] Interface adaptée au rôle connecté.

**Vue Directeur / Secrétaire**

- [x] Nombre de candidats actifs.
- [x] Contrats en cours.
- [x] Séances du jour.
- [x] Encaissements du mois et évolution.
- [x] Planning du jour.
- [x] Prochaines séances.
- [x] Derniers paiements.
- [x] Examens à venir.
- [x] Alertes sur les séances non validées.
- [x] Alertes sur les impayés.
- [x] Alertes sur l'assurance et la visite technique.
- [x] Graphique des encaissements sur six mois.
- [x] Répartition des contrats par catégorie de permis.

**Vue Moniteur**

- [x] Séances du jour.
- [x] Séances à valider.
- [x] Informations liées à son planning.

**Vue Candidat**

- [x] Séances personnelles.
- [x] Absences.
- [x] Reste à payer.
- [x] Examens et progression.

### 👤 11. Gestion du profil — UC14

- [x] Consultation des informations personnelles.
- [x] Modification du nom et du prénom.
- [x] Modification de l'adresse e-mail.
- [x] Modification du téléphone et de l'adresse.
- [x] Modification de la date de naissance.
- [x] Gestion de la photo de profil.
- [x] Vérification du type réel de fichier (JPG, PNG, WebP).
- [x] Limitation de la taille de la photo.
- [x] Changement du mot de passe avec vérification du mot de passe actuel.
- [x] Utilisation de `password_hash()` et indicateur de robustesse.

### 🚪 12. Déconnexion — UC15

- [x] Déconnexion sécurisée.
- [x] Destruction de la session utilisateur.
- [x] Redirection après déconnexion.

### ⚙️ 13. Paramètres du directeur

- [x] Espace de configuration réservé au directeur.
- [x] Gestion des informations de l'auto-école.
- [x] Nom de l'auto-école et représentant légal.
- [x] Numéros d'autorisation, registre, patente et RC.
- [x] Coordonnées de l'établissement.
- [x] Gestion du logo.
- [x] Gestion des catégories de permis.
- [x] Gestion des tarifs de base.
- [x] Protection contre la suppression d'une catégorie utilisée par un contrat.
- [x] Utilisation des informations de l'établissement dans les documents imprimables et les reçus.

### 🔎 14. Recherche et filtrage

- [x] Composant réutilisable `listFilter.js`.
- [x] Recherche insensible aux majuscules et aux accents.
- [x] Recherche multi-mots.
- [x] Filtres par statut, type et catégorie.
- [x] Filtrage par période de dates.
- [x] Filtrage par intervalle numérique.
- [x] Filtrage des échéances : valide, expire sous 30 jours ou expirée.
- [x] Compteur de résultats.
- [x] Réinitialisation des filtres.
- [x] Tri des colonnes.
- [x] Conservation des filtres au retour sur la page.
- [x] Intégration dans les modules concernés.

### 🖨️ 15. Documents administratifs et impression

- [x] Contrat d'apprentissage imprimable.
- [x] Carte candidat imprimable.
- [x] Reçu de paiement imprimable.
- [x] Documents avec les informations de l'auto-école.
- [x] Menu déroulant d'impression.
- [x] Modèles administratifs bilingues.

---

## 📏 Règles métier

Les règles métier sont contrôlées côté serveur. JavaScript intervient uniquement comme aide à la saisie.

| Domaine   | Règle                                                                            |
| --------- | -------------------------------------------------------------------------------- |
| Paiement  | Un paiement ne peut pas dépasser le reste à payer.                               |
| Paiement  | Un contrat annulé ou soldé n'accepte plus de paiement.                           |
| Paiement  | La date d'un paiement ne peut pas être dans le futur.                            |
| Examen    | Un examen ne peut être programmé que si le contrat est entièrement payé.         |
| Examen    | Le Code doit être réussi avant la Conduite lorsque la règle est activée.         |
| Examen    | Pas de nouvel examen d'un type déjà réussi.                                      |
| Examen    | Pas de nouvel examen du même type tant qu'un examen est programmé sans résultat. |
| Examen    | Le résultat ne peut être saisi qu'une fois la date de l'examen atteinte.         |
| Contrat   | Code et Conduite réussis entraînent automatiquement le statut « Terminé ».       |
| Contrat   | Une correction de résultat peut remettre le contrat à l'état « En cours ».       |
| Séance    | Un moniteur ne peut pas être réservé deux fois sur le même créneau.              |
| Séance    | Un véhicule ne peut pas être réservé deux fois sur le même créneau.              |
| Séance    | Une séance de Conduite exige un véhicule disponible.                             |
| Séance    | Une séance de Code n'utilise pas de véhicule.                                    |
| Séance    | Une séance réalisée ne peut plus être modifiée.                                  |
| Séance    | Seul le moniteur affecté peut valider sa séance.                                 |
| Catégorie | Une catégorie utilisée par un contrat ne peut pas être supprimée.                |

---

## 👤 Rôles et permissions

| Fonctionnalité                        |     Directeur      |     Secrétaire     |   Moniteur    |  Candidat   |
| ------------------------------------- | :----------------: | :----------------: | :-----------: | :---------: |
| Tableau de bord                       |         ✅         |         ✅         |      ✅       |     ✅      |
| Gestion des candidats                 |         ✅         | Selon autorisation |       —       |      —      |
| Gestion des contrats                  |         ✅         | Selon autorisation |       —       |      —      |
| Gestion des véhicules                 |         ✅         | Selon autorisation |       —       |      —      |
| Gestion du personnel                  |         ✅         | Selon autorisation |       —       |      —      |
| Consultation du planning              | Toutes les séances | Toutes les séances |  Ses séances  | Ses séances |
| Planification des séances             |         ✅         |         ✅         |       —       |      —      |
| Validation des séances                |         —          |         —          |      ✅       |      —      |
| Consultation des examens              |        Tous        |        Tous        | Ses candidats | Ses examens |
| Planification des examens             |         ✅         |         ✅         |       —       |      —      |
| Gestion financière                    |         ✅         | Selon autorisation |       —       |      —      |
| Consultation des paiements personnels |         —          |         —          |       —       |     ✅      |
| Gestion du profil                     |         ✅         |         ✅         |      ✅       |     ✅      |
| Paramètres de l'auto-école            |         ✅         |         —          |       —       |      —      |

Les permissions sont contrôlées côté serveur. Le masquage d'un élément dans la sidebar ne constitue pas à lui seul une protection d'accès.

---

## 🎨 Interface et expérience utilisateur

- [x] Header, Sidebar et Footer.
- [x] Design responsive : mobile, tablette et ordinateur.
- [x] Feuilles de style communes : `style.css`, `buttons.css`, `toast.css`.
- [x] Fichiers CSS organisés par module.
- [x] Notifications Toast pour les retours d'action.
- [x] Fenêtres modales avec `<dialog>`.
- [x] Tiroirs de détails, onglets et badges d'état.
- [x] Graphiques en HTML, CSS et SVG.
- [x] Info-bulles et tableaux alternatifs pour les graphiques.
- [x] Confirmations avant les actions destructrices.
- [x] États vides et messages d'erreur explicites.
- [x] Conservation des données saisies après certaines erreurs de validation.
- [x] Navigation contextuelle entre les modules.

---

## 🏗️ Architecture et routing

Le projet utilise une architecture MVC avec un Front Controller et un système de routing centralisé.

```text
Browser
   |
   v
public/index.php
   |
   v
Front Controller
   |
   v
Table de dispatch centralisée
   |
   v
Controller
   |
   v
Model (PDO)
   |
   v
MySQL

Controller
   |
   v
View (HTML / CSS / JavaScript)
```

**Éléments architecturaux :**

- [x] Architecture MVC.
- [x] Programmation orientée objet.
- [x] Front Controller.
- [x] Clean URLs avec Apache `mod_rewrite`.
- [x] Table de dispatch centralisée.
- [x] Actions CRUD standardisées : `index`, `create`, `store`, `edit`, `update`, `delete`.
- [x] Helpers : `redirect()`, `authorize()` et gestion des messages Flash.
- [x] Gestion des exceptions PDO avec `try/catch`.
- [x] Journalisation des erreurs avec `error_log()`.
- [x] Gestion des erreurs adaptée à l'environnement de développement et de production.

---

## 🗄️ Base de données

La base de données MySQL centralise les informations administratives, financières et pédagogiques.

### Tables principales

| Table           | Description                                                  |
| --------------- | ------------------------------------------------------------ |
| `role`          | Définition des rôles utilisateurs.                           |
| `utilisateur`   | Comptes des directeurs, secrétaires, moniteurs et candidats. |
| `categorie`     | Catégories de permis et tarifs de base.                      |
| `contrat`       | Contrats des candidats et informations associées.            |
| `paiement`      | Paiements liés aux contrats.                                 |
| `depense`       | Dépenses de l'auto-école.                                    |
| `seance`        | Séances de Code et de Conduite.                              |
| `participation` | Participants et présences aux séances.                       |
| `examen`        | Examens, résultats et numéros de tentative.                  |
| `vehicule`      | Parc automobile et informations administratives.             |
| `school_info`   | Informations générales de l'auto-école.                      |

### Caractéristiques

- [x] Relations entre les principales entités.
- [x] Clés primaires et étrangères.
- [x] Contraintes et types de données adaptés.
- [x] Utilisation des ENUM pour certains statuts et types.
- [x] Accès aux données avec PDO.
- [x] Requêtes préparées.
- [x] Transactions pour les opérations nécessitant plusieurs modifications.

---

## 🛠️ Technologies

| Domaine               | Technologie                     |
| --------------------- | ------------------------------- |
| Front-end             | HTML5, CSS3, JavaScript Vanilla |
| Back-end              | PHP 8                           |
| Programmation         | Programmation orientée objet    |
| Base de données       | MySQL 8                         |
| Accès aux données     | PDO                             |
| Architecture          | MVC, Front Controller           |
| Serveur web           | Apache, `mod_rewrite`           |
| Conception de données | MySQL Workbench                 |
| Maquettes             | Figma                           |
| Versioning            | Git et GitHub                   |

Aucun framework front-end ou back-end n'est utilisé.

---

## 📂 Structure du projet

Structure indicative à adapter à l'organisation réelle du dépôt :

```text
smart-auto-ecole/
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   │   ├── layouts/
│   │   ├── candidates/
│   │   ├── contrats/
│   │   ├── employes/
│   │   ├── vehicules/
│   │   ├── planning/
│   │   ├── examens/
│   │   ├── finances/
│   │   ├── profile/
│   │   ├── settings/
│   │   └── dashboard.php
│   │
│   ├── Core/
│   └── Helpers/
│
├── config/
│
├── database/
│   ├── smart_auto_ecole.sql
│   └── migrations/
│
├── docs/
│
├── public/
│   ├── css/
│   ├── js/
│   ├── uploads/
│   └── index.php
│
├── tests/
│
├── README.md
└── LICENSE
```

---

## 🚀 Installation

### Prérequis

- PHP 8 ou version supérieure.
- MySQL 8.
- Apache avec `mod_rewrite`.
- XAMPP, Laragon, WAMP ou un environnement équivalent.
- Navigateur web moderne.

### Étapes d'installation

1. Cloner le dépôt :

```bash
git clone https://github.com/USERNAME/smart-auto-ecole.git
```

2. Placer le projet dans le répertoire web local, par exemple `htdocs/smart-auto-ecole`.

3. Créer une base de données nommée `smart_auto_ecole`.

4. Importer le script SQL principal fourni dans le dossier `database/`.

5. Exécuter les éventuels scripts de migration fournis avec le projet.

6. Configurer les paramètres de connexion à la base de données et `BASE_URL` dans le dossier `config/`.

7. Vérifier les permissions d'écriture du dossier `public/uploads/`.

8. Activer Apache `mod_rewrite`.

9. Démarrer Apache et MySQL.

10. Ouvrir l'application :

```text
http://localhost/smart-auto-ecole/public/
```

11. Configurer les informations de l'auto-école et les catégories de permis depuis l'espace Paramètres du directeur.

**Important :** adapter les noms des fichiers SQL, les paramètres de configuration et les identifiants de connexion à ceux présents dans le dépôt réel.

---

## 🔒 Sécurité

Les principales mesures de sécurité intégrées au projet comprennent :

- [x] Requêtes préparées PDO.
- [x] Hachage des mots de passe avec `password_hash()`.
- [x] Vérification des mots de passe avec `password_verify()`.
- [x] Contrôle des permissions côté serveur.
- [x] Échappement des sorties HTML avec `htmlspecialchars()`.
- [x] Validation des données côté serveur.
- [x] Vérification des fichiers téléversés : type réel, taille et nom généré.
- [x] Suppressions et opérations sensibles effectuées via des requêtes POST.
- [x] Transactions pour les opérations multiples.
- [x] Gestion des erreurs sans exposer les informations techniques sensibles en production.

**Avant un déploiement public**, il est recommandé de vérifier la configuration HTTPS, la protection CSRF, la limitation des tentatives de connexion, les permissions des dossiers et la désactivation complète du mode DEBUG.

---

## 📚 Documentation

Le dossier `docs/` contient les documents liés à la conception et au développement du projet, notamment :

- Cahier des charges.
- Diagrammes de cas d'utilisation.
- Modèle conceptuel de données (MCD).
- Modèle logique de données (MLD).
- Dépendances fonctionnelles.
- Dictionnaire des données.
- Diagramme EER.
- Maquettes UI.
- Documentation de l'architecture MVC.
- Audit du routing.
- Journal de développement.

---

## 📍 État du projet

<badge color="success">Version 1.0 — Completed</badge>

**Smart Auto-École — Version 1.0 est terminée.**

Les principaux modules prévus ont été développés et intégrés dans une application web centralisée.

### Bilan de réalisation

- [x] Analyse et conception.
- [x] Architecture MVC et routing centralisé.
- [x] Base de données MySQL.
- [x] Authentification et gestion des rôles.
- [x] Gestion des candidats et des employés.
- [x] Gestion des véhicules et des contrats.
- [x] Gestion des paiements et des dépenses.
- [x] Gestion des séances et du planning.
- [x] Gestion des examens.
- [x] Dashboard adapté aux rôles.
- [x] Gestion du profil.
- [x] Paramètres du directeur.
- [x] Recherche et filtrage.
- [x] Documents administratifs et impression.
- [x] Amélioration de l'interface et de la navigation.

### Conclusion

Smart Auto-École est une application de gestion qui regroupe les principales opérations d'une auto-école au sein d'une seule plateforme.

Ce projet a permis de mettre en pratique le développement web Full Stack avec PHP orienté objet, MySQL, PDO, JavaScript Vanilla et une architecture MVC.

La version actuelle constitue une première version fonctionnelle et évolutive. De nouvelles fonctionnalités pourront être ajoutées selon les besoins futurs et les retours des utilisateurs.

---

## 👩‍💻 Auteur

**Nora Elayane**

Projet personnel réalisé dans le cadre de l'apprentissage du développement web Full Stack.

## 📄 Licence

Ce projet est distribué sous licence **MIT**.
