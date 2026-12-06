# 🚗 Smart Auto-École

![PHP](https://img.shields.io/badge/PHP-8-blue)
![MySQL](https://img.shields.io/badge/MySQL-8-orange)
![Architecture](https://img.shields.io/badge/Architecture-MVC-success)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-yellow)
![Status](https://img.shields.io/badge/Status-In--Progress-yellow)
![License](https://img.shields.io/badge/License-MIT-green)

**Smart Auto-École** est une application web de gestion d'auto-école développée avec **PHP 8, MySQL 8, HTML5, CSS3 et JavaScript Vanilla** (aucun framework). Elle repose sur une architecture **MVC**, la programmation orientée objet, PDO et un Front Controller avec table de dispatch centralisée.

Elle centralise la gestion des utilisateurs, candidats, employés, véhicules, contrats, paiements et dépenses, séances (planning), examens et documents administratifs, avec une interface adaptée à chaque rôle.

> 🚧 Projet en cours de développement. Les cases cochées correspondent aux fonctionnalités implémentées ; les tests fonctionnels complets (bout en bout, permissions, non-régression) restent à poursuivre.

---

## 📑 Sommaire

1. [Objectifs](#-objectifs)
2. [Fonctionnalités par module](#-fonctionnalités-par-module)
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
13. [Roadmap](#-roadmap)
14. [État actuel et prochaine étape](#-état-actuel-du-projet)

---

## 🎯 Objectifs

- Digitaliser et centraliser la gestion d'une auto-école.
- Suivre les candidats, leurs contrats, leurs paiements, leurs séances et leurs examens.
- Offrir à chaque rôle (directeur, secrétaire, moniteur, candidat) une vue adaptée.
- Appliquer les règles métier côté serveur (solde, examens, conflits de planning).
- Mettre en pratique PHP orienté objet, MVC et PDO dans une application maintenable, responsive et sécurisée.

---

## ✨ Fonctionnalités par module

### 🔐 Authentification et autorisations — UC01

- [x] Authentification et déconnexion
- [x] Contrôle d'accès par rôle (RBAC) avec `authorize()` côté serveur
- [x] Sidebar filtrée selon le rôle
- [ ] Tests approfondis des permissions et des scénarios de sécurité

### 👥 Gestion des utilisateurs — UC02

- [x] Structure des utilisateurs et des rôles
- [x] Création / modification via les modules concernés, gestion des statuts, suppression
- [ ] Audit complet des opérations et des permissions sur tous les profils

### 👨‍🎓 Gestion des candidats — UC03

- [x] Liste, création (rôle candidat attribué automatiquement), modification
- [x] Archivage / réactivation, suppression définitive
- [x] Photos de profil avec prévisualisation
- [x] Validation des formulaires, Flash Messages / Toasts
- [x] Fiche détaillée, historique des contrats, documents administratifs

### 👥 Gestion des employés — UC04 (secrétaires et moniteurs)

- [x] Liste, consultation, création, modification, suppression
- [x] Rôles, statuts, archivage / activation, photos de profil
- [ ] Tests fonctionnels et de permissions approfondis

### 🚗 Gestion des véhicules — UC05

- [x] CRUD complet, gestion de l'état (`Disponible`, `Maintenance`, `En panne`)
- [x] Validation côté client, gestion des erreurs PDO, badges d'état, toasts
- [x] Suivi des dates d'assurance et de visite technique (alertes sur le dashboard)

### 📄 Gestion des contrats — UC06

- [x] CRUD, validation des données, relation Contrat ↔ Candidat
- [x] Numéro d'enregistrement `num_enregistrement`
- [x] Vue détaillée avec informations financières
- [x] Récupération des informations de l'auto-école et du véhicule
- [x] Navigation contextuelle fiche candidat ↔ contrats
- [x] **Passage automatique en « Terminé »** quand le candidat a réussi le code et la conduite

### 💰 Paiements & Finances — UC07

**Dans la fiche du contrat**

- [x] Enregistrement des paiements, total payé, solde restant, barre de progression
- [x] Reçu de paiement imprimable (`recu_paiement.php`) avec logo
- [ ] Vérification complète de la modification et de la suppression d'un paiement

**Page « Paiements & Finances »** (module `FinanceController` / modèle `Finance`)

- [x] **Encaissement** depuis une fenêtre modale : choix du contrat, bouton « Solder », mode de paiement, référence unique
- [x] **Onglet Impayés** : contrats non soldés avec progression et bouton « Encaisser » pré-rempli
- [x] **Dépenses de l'auto-école** (nouvelle table `depense`) : ajout, modification, suppression, **types sous forme d'ENUM** (Carburant, Entretien véhicule, Assurance, Salaires, Loyer, Électricité / Eau, Internet / Téléphone, Fournitures, Frais d'examen, Impôts et taxes, Marketing, Autre)
- [x] **Bilan** par période (ce mois, mois dernier, année, tout) : encaissé, dépenses, résultat net, reste à encaisser
- [x] Graphique encaissements vs dépenses sur 6 mois et répartition des dépenses par type
- [x] Reçu imprimable avec l'en-tête de l'auto-école (nom, adresse, logo issus des Paramètres)
- [x] Vue candidat en lecture seule : ses contrats, sa progression de paiement, son historique et ses reçus
- [x] Refus côté serveur : montant supérieur au reste à payer, contrat annulé ou déjà soldé, date future, référence en doublon

### 📅 Séances et planning — UC08 / UC09 / UC10

- [x] **UC08 — Planifier une séance** (directeur, secrétaire) sur une page dédiée, avec modification tant que la séance n'est pas réalisée
- [x] Type **Code** ou **Conduite** : le champ véhicule n'apparaît que pour la conduite
- [x] Affectation d'un moniteur, d'un véhicule disponible et de plusieurs candidats
- [x] Candidats listés avec leur **catégorie de permis** (contrats « En cours »), filtrables par catégorie et recherche
- [x] **Détection des conflits** de moniteur et de véhicule sur un même créneau
- [x] **UC09 — Consulter le planning selon le rôle** : calendrier hebdomadaire et vue liste, drawer de détail, statistiques
  - directeur / secrétaire : toutes les séances
  - moniteur : ses séances
  - candidat : ses propres séances
- [x] **UC10 — Valider une séance** (moniteur) avec remarque et saisie des présences (`En attente`, `Présent`, `Absent`)
- [x] Une séance **réalisée** est verrouillée : plus d'ajout de candidat, plus de modification
- [x] Suppression d'une séance avec ses participations (transaction)

### 📝 Examens — UC11 / UC12

- [x] **UC11 — Planifier un examen** (directeur, secrétaire) : type Code ou Conduite, date, candidat choisi parmi les contrats en cours
- [x] Numéro de tentative calculé automatiquement
- [x] Reprogrammation et suppression tant qu'aucun résultat n'est saisi
- [x] Saisie du résultat (`Réussi` / `Échec`) une fois la date passée, avec correction possible
- [x] **UC12 — Consulter les examens** selon le rôle (gestion : tous ; moniteur : ses candidats ; candidat : les siens avec son parcours code / conduite)
- [x] Statistiques (à venir, résultats en attente, réussis, taux de réussite), filtres par type, statut et recherche
- [x] Règles appliquées côté serveur (voir [Règles métier](#-règles-métier))

### 📊 Tableau de bord — UC13

- [x] Dashboard **piloté par les données réelles** et **adapté au rôle** (gestion, moniteur, candidat)
- [x] Gestion : candidats actifs, contrats en cours, séances du jour, encaissements du mois avec évolution
- [x] Planning du jour, prochaines séances, derniers paiements, examens à venir
- [x] « À surveiller » : séances non validées, impayés, assurance / visite technique expirées ou proches
- [x] Graphique des encaissements sur 6 mois et répartition des contrats par permis
- [x] Moniteur : séances à valider, planning du jour ; candidat : séances, absences, reste à payer, examens
- [ ] Statistiques avancées (comparaisons annuelles, export)

### 👤 Mon profil

- [x] Consultation et modification de ses informations (nom, prénom, e-mail unique, téléphone, adresse, date de naissance)
- [x] Photo de profil (JPG / PNG / WebP, 2 Mo, contrôle du contenu réel du fichier) partagée avec les autres modules
- [x] Changement de mot de passe (mot de passe actuel requis, `password_hash`, indicateur de robustesse)
- [x] Chiffres clés selon le rôle (séances, contrats, examens réussis)

### ⚙️ Paramètres (directeur uniquement)

- [x] **Informations de l'auto-école** (table `school_info`) : nom, représentant légal, numéros d'autorisation, de registre, de patente et RC, coordonnées, logo
- [x] **Catégories de permis et tarifs de base** : ajout, modification, suppression (refusée si des contrats utilisent la catégorie)
- [x] Les informations alimentent les documents imprimables et les reçus

### 🔎 Recherche et filtres de listes

- [x] Composant réutilisable `listFilter.js` : s'applique à un tableau existant, sans modifier ses lignes (colonnes retrouvées par leur en-tête)
- [x] Recherche insensible aux accents et aux majuscules, multi-mots
- [x] Filtres par liste déroulante, état d'**échéance** (valide / expire sous 30 jours / expirée), **période de dates**, **intervalle numérique**
- [x] Compteur de résultats, bouton Réinitialiser, tri par colonne, filtres conservés au retour sur la page
- [ ] Intégration sur les listes Candidats, Contrats, Véhicules et Personnel

### 🖨️ Impression et documents administratifs

- [x] Contrat d'Apprentissage et Carte Candidat (modèles bilingues)
- [x] Reçu de paiement
- [x] Menu déroulant d'impression
- [ ] Attestation d'Inscription

---

## 📏 Règles métier

Ces règles sont appliquées **côté serveur** (le JavaScript n'est qu'une aide à la saisie).

| Domaine   | Règle                                                                                                                                             |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| Paiement  | Un montant ne peut pas dépasser le reste à payer ; un contrat annulé ou soldé n'accepte plus de paiement ; la date ne peut pas être dans le futur |
| Examen    | **Un examen ne peut être programmé que si le contrat est entièrement payé**                                                                       |
| Examen    | Le **code doit être réussi avant la conduite** (désactivable : `CODE_AVANT_CONDUITE`)                                                             |
| Examen    | Pas de nouvel examen d'un type déjà réussi, ni tant qu'un examen du même type est programmé sans résultat                                         |
| Examen    | Le résultat ne peut être saisi qu'une fois la date atteinte                                                                                       |
| Contrat   | Code **et** conduite réussis ⇒ contrat automatiquement « Terminé » ; une correction de résultat le remet « En cours »                             |
| Séance    | Le moniteur et le véhicule ne peuvent pas être réservés deux fois sur le même créneau                                                             |
| Séance    | La séance « Conduite » exige un véhicule disponible ; la séance « Code » n'en utilise pas                                                         |
| Séance    | Une séance « Réalisée » ne peut plus être modifiée et n'accepte plus de candidat                                                                  |
| Séance    | Seul le moniteur affecté peut valider sa séance                                                                                                   |
| Catégorie | Une catégorie utilisée par un contrat ne peut pas être supprimée                                                                                  |

---

## 👤 Rôles et permissions

| Fonctionnalité                               | Directeur |    Secrétaire     |     Moniteur     |    Candidat    |
| -------------------------------------------- | :-------: | :---------------: | :--------------: | :------------: |
| Tableau de bord                              |    ✅     |        ✅         |   ✅ (le sien)   |  ✅ (le sien)  |
| Candidats, contrats, véhicules, personnel    |    ✅     | ✅ (selon module) |        —         |       —        |
| Planning : consulter                         |  ✅ tout  |      ✅ tout      |  ✅ ses séances  | ✅ ses séances |
| Planning : planifier / modifier / supprimer  |    ✅     |        ✅         |        —         |       —        |
| Planning : valider une séance                |     —     |         —         |        ✅        |       —        |
| Examens : consulter                          |  ✅ tout  |      ✅ tout      | ✅ ses candidats |  ✅ les siens  |
| Examens : planifier, résultats               |    ✅     |        ✅         |        —         |       —        |
| Paiements & Finances : encaisser, dépenses   |    ✅     |        ✅         |        —         |       —        |
| Paiements & Finances : supprimer             |    ✅     |         —         |        —         |       —        |
| Paiements : consulter ses paiements et reçus |     —     |         —         |        —         |       ✅       |
| Mon profil                                   |    ✅     |        ✅         |        ✅        |       ✅       |
| Paramètres                                   |    ✅     |         —         |        —         |       —        |

Les accès sont vérifiés côté serveur sur chaque action, pas seulement masqués dans la sidebar.

---

## 🎨 Interface et expérience utilisateur

- [x] Header, Sidebar et Footer ; design responsive (mobile, tablette, bureau)
- [x] Feuilles de style communes (`style.css`, `buttons.css`, `toast.css`) et un fichier CSS par module (préfixes `pl-`, `ex-`, `fi-`, `st-`, `pf-`, `db-`, `lf-`)
- [x] Toast Notifications pour tous les retours d'action
- [x] Fenêtres modales (`<dialog>`), tiroir de détail, onglets, badges d'état
- [x] Graphiques en HTML/CSS/SVG accessibles : info-bulles, tableau alternatif pour lecteurs d'écran, couleurs lisibles en cas de daltonisme
- [x] Confirmations avant les actions destructrices
- [x] États vides, messages d'erreur clairs, formulaires conservant la saisie après une erreur
- [x] Navigation contextuelle entre les pages

---

## 🏗️ Architecture et routing

```text
Browser
   |
   v
public/index.php  (Front Controller)
   |
   v
Table de dispatch centralisée  ('/route' => [Controller::class, 'action'])
   |
   v
Controller ---> Model (PDO) ---> MySQL
   |
   v
View (HTML/CSS) + JavaScript Vanilla
```

- [x] Front Controller et Clean URLs (Apache `mod_rewrite`)
- [x] Actions CRUD standardisées : `index`, `create`, `store`, `edit`, `update`, `delete`
- [x] Helpers `redirect()`, `authorize()`, messages Flash en session
- [x] Gestion des exceptions `try/catch` PDO et journalisation `error_log()`
- [x] Mode `DEBUG` par contrôleur : détail des erreurs SQL en développement, message générique en production
- [ ] Tests de non-régression de toutes les routes

Routes des modules récents :

```text
/planning                  /planning/create      /planning/store     /planning/edit     /planning/update
/planning/delete           /planning/addParticipant  /planning/removeParticipant
/planning/updatePresence   /planning/validate

/exams                     (liste des examens)
/examens/create            /examens/store        /examens/edit       /examens/update
/examens/delete            /examens/resultat

/finances                  /finances/paiement/store   /finances/paiement/delete
/finances/depense/store    /finances/depense/update   /finances/depense/delete
/finances/recu

/profile                   /profile/update       /profile/password

/settings                  /settings/school
/settings/categorie/store  /settings/categorie/update /settings/categorie/delete

/dashboard   /candidates   /contrats   /employes   /vehicules
```

Les chemins exacts dépendent de la table de dispatch ; chaque contrôleur déclare une constante (`ROUTE`, `LISTE`) à ajuster si une URL diffère.

---

## 🗄️ Base de données

Tables principales : `role`, `utilisateur`, `categorie`, `contrat`, `paiement`, `depense`, `seance`, `participation`, `examen`, `vehicule`, `school_info`.

| Table           | Rôle                                                                                               |
| --------------- | -------------------------------------------------------------------------------------------------- |
| `utilisateur`   | Comptes (directeur, secrétaire, moniteur, candidat), photo, état                                   |
| `categorie`     | Catégories de permis et prix de base                                                               |
| `contrat`       | Contrat d'un candidat (prix final, statut `En cours` / `Terminé` / `Annulé`, `num_enregistrement`) |
| `paiement`      | Paiements d'un contrat (montant, date, mode, référence unique)                                     |
| `depense`       | **Dépenses de l'auto-école** (type en `ENUM`, montant, date, mode, référence, auteur)              |
| `seance`        | Séances Code / Conduite (moniteur, véhicule, date, horaires, statut, remarque du moniteur)         |
| `participation` | Candidats d'une séance et présence (`En attente`, `Présent`, `Absent`)                             |
| `examen`        | Examens d'un contrat (type, date, résultat `Réussi` / `Échec`, numéro de tentative)                |
| `vehicule`      | Parc automobile, assurance, visite technique, état                                                 |
| `school_info`   | Informations de l'auto-école (ligne unique `id = 1`)                                               |

Scripts SQL de migration fournis avec les modules :

- `alters.sql` — colonnes `statut` / `remarque_moniteur` des séances, `num_enregistrement`
- `planning_fix.sql` — `participation.presence` en `ENUM('En attente','Présent','Absent')`
- `finance.sql` — création de la table `depense`

---

## 🛠️ Technologies

| Domaine         | Technologie                                      |
| --------------- | ------------------------------------------------ |
| Front-end       | HTML5, CSS3, JavaScript Vanilla (sans framework) |
| Back-end        | PHP 8, programmation orientée objet              |
| Base de données | MySQL 8, accès via PDO                           |
| Architecture    | MVC, Front Controller                            |
| Serveur web     | Apache (`mod_rewrite`)                           |
| Conception      | MySQL Workbench (MCD / MLD / EER), Figma         |
| Versioning      | Git / GitHub                                     |

---

## 📂 Structure du projet

Structure indicative (à faire correspondre à la version réelle du dépôt) :

```text
smart-auto-ecole/
├── app/
│   ├── Controllers/     # HomeController, PlanningController, ExamenController,
│   │                    # FinanceController, ProfileController, SettingsController…
│   ├── Models/          # Dashboard, seance, participation, examen, finance,
│   │                    # profil, parametres…
│   ├── Views/
│   │   ├── layouts/     # header, sidebar, footer
│   │   ├── candidates/  contrats/  employes/  vehicules/
│   │   ├── planning/    examens/   finances/
│   │   ├── profile/     settings/  dashboard.php
│   ├── Core/
│   └── Helpers/
├── config/              # config/app.php (BASE_URL), base de données
├── database/            # smart_auto_ecole.sql, scripts de migration, .mwb
├── docs/
├── public/
│   ├── css/             # style, buttons, toast + un fichier par module
│   ├── js/              # un fichier par module + listFilter.js
│   ├── uploads/         # photos de profil, logo de l'auto-école
│   └── index.php        # Front Controller
├── tests/
├── README.md
└── LICENSE
```

---

## 🚀 Installation

**Prérequis :** PHP 8+, MySQL 8, Apache avec `mod_rewrite`, un environnement local (XAMPP, Laragon, WAMP…).

1. Placer le projet dans le dossier web, par exemple `htdocs/smart-auto-ecole`.
2. Créer la base `smart_auto_ecole` et importer `database/smart_auto_ecole.sql`.
3. Exécuter ensuite les scripts de migration (`alters.sql`, `planning_fix.sql`, `finance.sql`).
4. Vérifier la connexion à la base et `BASE_URL` dans `config/`.
5. S'assurer que `public/uploads/` est accessible en écriture par le serveur web.
6. Activer `mod_rewrite` puis ouvrir `http://localhost/smart-auto-ecole/public/`.
7. Renseigner l'auto-école dans **Paramètres** (nom, coordonnées, logo) et créer au moins une catégorie de permis avant les premiers contrats.

---

## 🔒 Sécurité

- [x] Requêtes préparées PDO sur l'ensemble des modèles
- [x] Mots de passe hachés avec `password_hash` / `password_verify`
- [x] Autorisations vérifiées côté serveur à chaque action
- [x] Échappement systématique des sorties (`htmlspecialchars`) dans les vues
- [x] Validation côté serveur de toutes les saisies ; la validation JavaScript n'est qu'un confort
- [x] Téléversements contrôlés (type MIME réel, taille, nom de fichier généré, jamais le nom d'origine)
- [x] Suppressions et validations en `POST` uniquement, avec confirmation
- [x] Transactions pour les opérations multiples (séance + participations, résultat d'examen + statut du contrat)
- [ ] Protection CSRF (jetons de formulaire)
- [ ] Limitation des tentatives de connexion
- [ ] Désactiver `DEBUG` dans chaque contrôleur avant le déploiement

---

## 📚 Documentation

La documentation se trouve dans [`docs/`](docs/) :

- Cahier des Charges et diagrammes de Use Cases
- MCD, MLD, dépendances fonctionnelles, dictionnaire des données, diagramme EER
- Maquettes UI, architecture MVC
- Journal du projet et audit du routing
- Guide d'installation

---

## 🗺️ Roadmap

### Analyse et conception

- [x] Cahier des Charges et Use Cases
- [x] MCD, MLD, dépendances fonctionnelles, dictionnaire des données
- [x] Diagramme EER et conception de la base de données

### Architecture et interface

- [x] Maquettes et layout général
- [x] Architecture MVC, Front Controller, Clean URLs, routing centralisé
- [x] Standardisation des actions CRUD, helpers, gestion des erreurs
- [x] Interface responsive et notifications

### Modules métier

- [x] Authentification et RBAC — UC01
- [x] Candidats — UC03, Employés — UC04, Véhicules — UC05
- [x] Contrats — UC06 (clôture automatique selon les examens)
- [x] Paiements & Finances — UC07 (encaissement, impayés, dépenses, bilan, reçus)
- [x] Séances et planning — UC08 / UC09 / UC10
- [x] Examens — UC11 / UC12
- [x] Dashboard par rôle — UC13 (première version complète)
- [x] Mon profil et Paramètres
- [x] Composant de recherche et filtres
- [x] Intégration des filtres sur toutes les listes
- [x] Attestation d'Inscription
- [x] Statistiques avancées

### Tests et finalisation

- [ ] Tests fonctionnels de bout en bout
- [ ] Tests CRUD et validations
- [ ] Tests de navigation et de non-régression des routes
- [ ] Tests des autorisations par rôle
- [ ] Protection CSRF et vérifications de sécurité
- [ ] Optimisation du code et de la base de données
- [ ] Vérification responsive finale
- [ ] Mise à jour de la documentation
- [ ] Déploiement

---

## 📍 État actuel du projet

**Statut : en cours de développement — tous les modules métier prévus sont en place ; la phase de tests et de finalisation commence.**

### Éléments implémentés

- Conception de la base de données, architecture MVC, Front Controller et routing centralisé
- Authentification, autorisations par rôle et sidebar filtrée
- Candidats, employés, véhicules, contrats et documents imprimables
- Paiements et finances : encaissement, impayés, dépenses, bilan, reçus avec en-tête de l'auto-école
- Planning des séances avec détection de conflits, validation par le moniteur et présences
- Examens avec règles de progression, de paiement et clôture automatique du contrat
- Dashboard adapté à chaque rôle, page Mon profil et page Paramètres
- Composant de recherche et de filtres réutilisable

### Prochaine étape

1. **Intégrer les filtres** aux listes Candidats, Contrats, Véhicules et Personnel.
2. **Tester de bout en bout** les parcours complets : inscription → contrat → paiements → séances → examens → clôture du contrat.
3. **Vérifier les permissions** de chaque rôle sur chaque route, puis ajouter la protection CSRF.
4. Terminer l'**Attestation d'Inscription** et les statistiques avancées.
5. Désactiver le mode `DEBUG`, mettre à jour la documentation et préparer le déploiement.

---

## 👩‍💻 Auteur

**Nora Elayane**

Projet personnel réalisé dans le cadre de l'apprentissage du développement web Full Stack.

## 📄 Licence

Ce projet est distribué sous licence **MIT**.
