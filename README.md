# 🚗 Smart Auto-École

<p align="center">
  <img src="docs/images/logo.png" alt="Smart Auto-École Logo" width="180">
</p>

<h3 align="center">Driving School Management System</h3>

<p align="center">
  A web-based application designed to simplify and digitalize driving school management.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8-blue" alt="PHP 8">
  <img src="https://img.shields.io/badge/MySQL-8-orange" alt="MySQL 8">
  <img src="https://img.shields.io/badge/Architecture-MVC-success" alt="MVC">
  <img src="https://img.shields.io/badge/JavaScript-Vanilla-yellow" alt="JavaScript">
  <img src="https://img.shields.io/badge/Status-Completed-brightgreen" alt="Completed">
  <img src="https://img.shields.io/badge/Version-1.0-blue" alt="Version 1.0">
  <img src="https://img.shields.io/badge/License-MIT-green" alt="MIT License">
</p>

---

## 📖 About the Project

**Smart Auto-École** is a web-based driving school management system developed using **PHP 8, MySQL 8, HTML5, CSS3, and Vanilla JavaScript**, without relying on any PHP or front-end framework.

The application follows the **MVC (Model-View-Controller) architecture**, Object-Oriented Programming (OOP), PDO, and a centralized Front Controller and routing system.

It aims to centralize the administrative, financial, and educational activities of a driving school, including candidate management, employees, vehicles, contracts, payments, expenses, driving lessons, planning, exams, and administrative documents.

The system provides role-based interfaces for four main user profiles:

- Director
- Secretary
- Monitor
- Candidate

> **Project Status: Version 1.0 Completed**  
> The main planned modules have been developed and integrated. The project remains open to future improvements and extensions.

---

## 📑 Table of Contents

1. [Project Objectives](#-project-objectives)
2. [Application Preview](#-application-preview)
3. [Main Features](#-main-features)
4. [Business Rules](#-business-rules)
5. [Roles and Permissions](#-roles-and-permissions)
6. [MVC Architecture](#-mvc-architecture)
7. [Database Design](#-database-design)
8. [Technologies](#-technologies)
9. [Project Structure](#-project-structure)
10. [Installation](#-installation)
11. [Security](#-security)
12. [Documentation](#-documentation)
13. [Future Improvements](#-future-improvements)
14. [Project Status](#-project-status)
15. [Author](#-author)
16. [License](#-license)

---

## 🎯 Project Objectives

The main objectives of Smart Auto-École are:

- Digitalize and centralize driving school management.
- Simplify candidate and employee administration.
- Manage training contracts, payments, and expenses.
- Organize Code and Driving lessons.
- Schedule and track candidate exams.
- Provide dashboards adapted to user roles.
- Automate business rules and reduce management errors.
- Apply PHP OOP, MVC, PDO, and database design principles in a structured web application.

---

## 🖥️ Application Preview

Here are some screenshots and visual elements from Smart Auto-École.

### Dashboard

<p align="center">
  <img src="docs/images/dash.png" alt="Smart Auto-École Dashboard" width="850">
</p>

### Authentication

<p align="center">
  <img src="docs/images/loginPic.png" alt="Login Interface" width="750">
</p>

### Candidate Management

<p align="center">
  <img src="docs/images/cartecandidat.png" alt="Candidate Card" width="750">
</p>

### Employee and Monitor Management

<p align="center">
  <img src="docs/images/moniteur.png" alt="Monitor Management" width="750">
</p>

### Contracts and Administrative Documents

<p align="center">
  <img src="docs/images/con.png" alt="Contract Management Interface" width="750">
</p>

<p align="center">
  <img src="docs/images/contratprint.png" alt="Printable Training Contract" width="750">
</p>

### Payments and Receipts

<p align="center">
  <img src="docs/images/paiements.png" alt="Payment Management" width="750">
</p>

<p align="center">
  <img src="docs/images/recu.png" alt="Printable Payment Receipt" width="750">
</p>

### Driving Lessons and Planning

<p align="center">
  <img src="docs/images/seancePlanifie2.png" alt="Scheduled Driving Lessons" width="850">
</p>

### Code Training

<p align="center">
  <img src="docs/images/codepic.png" alt="Code Training Interface" width="750">
</p>

---

## ✨ Main Features

### 1. Authentication and Authorization

- User authentication and logout.
- Session management.
- Role-Based Access Control (RBAC).
- Server-side authorization using `authorize()`.
- Navigation and sidebar adapted to the connected user's role.

### 2. User Management

- User accounts and role management.
- Account creation and modification through the relevant modules.
- User status management.
- Activation, archiving, and deletion according to permissions.
- Access restrictions based on roles.

### 3. Candidate Management

- Candidate listing and consultation.
- Candidate registration and profile modification.
- Automatic assignment of the candidate role.
- Archiving and reactivation.
- Permanent deletion.
- Profile photo management with preview.
- Form validation and Flash/Toast notifications.
- Detailed candidate profile.
- Contract history and administrative documents.

### 4. Employee Management

Management of secretaries and monitors.

- Employee listing and consultation.
- Creation, modification, and deletion.
- Role and status management.
- Archiving and activation.
- Profile photo management.
- Role-based access control.

### 5. Vehicle Management

- Complete vehicle CRUD operations.
- Vehicle status management:
  - Available
  - Maintenance
  - Out of service
- Server-side validation.
- PDO error handling.
- Vehicle status indicators.
- Insurance expiration tracking.
- Technical inspection tracking.
- Dashboard alerts.

### 6. Training Contract Management

- Contract creation, consultation, modification, and deletion.
- Relationships between candidates and contracts.
- Contract registration number management (`num_enregistrement`).
- Detailed contract information.
- Financial information tracking.
- School and vehicle information integration.
- Navigation between candidate profiles and their contracts.
- Automatic transition to the Completed status when the candidate passes both Code and Driving exams.

### 7. Payments and Financial Management

**Payments**

- Payment registration.
- Automatic calculation of total paid and remaining balance.
- Payment progress indicators.
- Payment method management.
- Unique transaction references.
- Printable payment receipts with the school logo.
- Candidate access to personal payments and receipts.

**Unpaid Contracts**

- List of contracts with outstanding balances.
- Payment progress visualization.
- Payment registration directly from the unpaid contracts list.
- Automatic pre-filling of contract information.

**Expenses**

- Expense registration.
- Expense modification and deletion.
- Expense categorization.

Available categories include fuel, vehicle maintenance, insurance, salaries, rent, utilities, internet, supplies, exam fees, taxes, marketing, and other expenses.

**Financial Monitoring**

- Financial summaries by period:
  - Current month
  - Previous month
  - Current year
  - All-time overview
- Total payments received.
- Total expenses.
- Net financial result.
- Outstanding balances.
- Six-month revenue and expense charts.
- Expense distribution by category.
- Printable financial receipts.

### 8. Driving Lessons and Planning

**Session Scheduling**

- Creation and modification of sessions.
- Code and Driving session types.
- Monitor assignment.
- Vehicle assignment for Driving sessions.
- Multiple candidates per session.
- Candidate filtering by driving license category.
- Instant candidate search.
- Monitor and vehicle scheduling conflict detection.
- Session modification restrictions after completion.

**Planning Consultation**

- Interactive weekly calendar.
- List view of sessions.
- Visual distinction between Code and Driving sessions.
- Detailed session consultation.
- Planning statistics.
- Role-based planning views:
  - Director and Secretary: all sessions.
  - Monitor: assigned sessions.
  - Candidate: personal sessions.

**Attendance and Session Validation**

- Session validation by the assigned monitor.
- Attendance statuses: Pending, Present, Absent.
- Individual remarks.
- Official session validation.
- Locking completed sessions.
- Transaction-based deletion of sessions and associated participations.

### 9. Exam Management

**Exam Scheduling**

- Scheduling Code and Driving exams.
- Candidate selection from active contracts.
- Automatic attempt number calculation.
- Exam rescheduling.
- Deletion before result entry.
- Result entry after the exam date.
- Result correction.

**Exam Consultation**

- Role-based exam consultation.
- Management view of all exams.
- Monitor view of assigned candidates' exams.
- Candidate view of personal exam history.
- Code and Driving progress tracking.
- Exam statistics.
- Type and status filters.
- Exam search.

### 10. Role-Based Dashboard

The dashboard displays real application data and adapts to the connected user's role.

**Director / Secretary**

- Active candidate count.
- Ongoing contracts.
- Daily sessions.
- Monthly revenue and evolution.
- Daily planning.
- Upcoming sessions.
- Recent payments.
- Upcoming exams.
- Unvalidated session alerts.
- Unpaid contract alerts.
- Vehicle insurance and technical inspection alerts.
- Six-month revenue chart.
- Contract distribution by license category.

**Monitor**

- Daily sessions.
- Sessions awaiting validation.
- Personal planning information.

**Candidate**

- Personal sessions.
- Absences.
- Remaining balance.
- Exams and progress.

### 11. Profile Management

- Personal information consultation.
- Name and surname modification.
- Email, phone, and address modification.
- Date of birth modification.
- Profile photo management.
- File type validation (JPG, PNG, WebP).
- Photo size limitation.
- Password modification with current password verification.
- Password hashing using `password_hash()`.

### 12. School Settings

Director-only configuration area.

- Driving school information.
- School name and legal representative.
- Authorization, register, patent, and RC numbers.
- Contact information.
- School logo management.
- Driving license category management.
- Base tariff management.
- Protection against deleting categories used by existing contracts.
- School information integration into printable documents and receipts.

### 13. Search and Filtering

- Reusable `listFilter.js` component.
- Case-insensitive and accent-insensitive search.
- Multi-word search.
- Status, type, and category filters.
- Date range filtering.
- Numeric range filtering.
- Expiration status filtering.
- Result counter.
- Filter reset.
- Column sorting.
- Filter persistence when returning to a page.
- Integration into relevant management modules.

### 14. Administrative Documents and Printing

- Printable training contracts.
- Printable candidate cards.
- Printable payment receipts.
- School information included in documents.
- Print dropdown menu.
- Bilingual administrative templates.

---

## 📏 Business Rules

Business rules are validated on the server side. JavaScript is used only to assist user input.

| Domain   | Business Rule                                                             |
| -------- | ------------------------------------------------------------------------- |
| Payment  | A payment cannot exceed the remaining balance.                            |
| Payment  | Cancelled or fully paid contracts cannot receive additional payments.     |
| Payment  | Payment dates cannot be in the future.                                    |
| Exam     | An exam can only be scheduled if the contract is fully paid.              |
| Exam     | Code must be passed before Driving when the rule is enabled.              |
| Exam     | A successfully passed exam cannot be scheduled again.                     |
| Exam     | A new exam of the same type cannot be scheduled while another is pending. |
| Exam     | Results can only be entered once the exam date is reached.                |
| Contract | Passing both Code and Driving automatically completes the contract.       |
| Session  | A monitor cannot be assigned to overlapping sessions.                     |
| Session  | A vehicle cannot be assigned to overlapping sessions.                     |
| Session  | Driving sessions require an available vehicle.                            |
| Session  | Code sessions do not require a vehicle.                                   |
| Session  | Completed sessions cannot be modified.                                    |
| Session  | Only the assigned monitor can validate their session.                     |
| Category | A license category used by a contract cannot be deleted.                  |

---

## 👤 Roles and Permissions

The application supports four main roles.

| Functionality         | Director     | Secretary               | Monitor             | Candidate    |
| --------------------- | ------------ | ----------------------- | ------------------- | ------------ |
| Dashboard             | Yes          | Yes                     | Yes                 | Yes          |
| Candidate Management  | Yes          | According to permission | —                   | —            |
| Contract Management   | Yes          | According to permission | —                   | —            |
| Vehicle Management    | Yes          | According to permission | —                   | —            |
| Employee Management   | Yes          | According to permission | —                   | —            |
| Planning Consultation | All sessions | All sessions            | Own sessions        | Own sessions |
| Session Scheduling    | Yes          | Yes                     | —                   | —            |
| Session Validation    | —            | —                       | Yes                 | —            |
| Exam Consultation     | All exams    | All exams               | Assigned candidates | Own exams    |
| Exam Scheduling       | Yes          | Yes                     | —                   | —            |
| Financial Management  | Yes          | According to permission | —                   | —            |
| Personal Payments     | —            | —                       | —                   | Yes          |
| Profile Management    | Yes          | Yes                     | Yes                 | Yes          |
| School Settings       | Yes          | —                       | —                   | —            |

Permissions are checked on the server side. Hiding an interface element does not replace authorization checks.

---

## 🎨 Interface and User Experience

- Responsive design for desktop, tablet, and mobile.
- Shared Header, Sidebar, and Footer layouts.
- Common stylesheets.
- Module-specific CSS files.
- Toast notifications.
- Modal dialogs using `<dialog>`.
- Detail drawers, tabs, and status badges.
- Charts built with HTML, CSS, and SVG.
- Tooltips and alternative chart tables.
- Confirmation before destructive actions.
- Empty states and explicit error messages.
- Preservation of form data after certain validation errors.
- Contextual navigation between modules.

---

## 🏗️ MVC Architecture

Smart Auto-École follows the **Model-View-Controller (MVC)** architectural pattern with a centralized Front Controller and routing system.

### Request Lifecycle

```text
                 Browser
                    |
                    v
                HTTP Request
                    |
                    v
                 Apache
                    |
                    v
                .htaccess
                    |
                    v
             public/index.php
                    |
                    v
              Front Controller
                    |
                    v
          Centralized Route Dispatch
                    |
                    v
                Controller
                 /      \
                v        v
             Model    Validation
                |
                v
              PDO
                |
                v
              MySQL
                |
                v
             Controller
                |
                v
               View
                |
                v
             HTML Response
```

### Main MVC Responsibilities

- **Model:** handles data access and database interactions.
- **View:** manages the user interface and presentation.
- **Controller:** receives requests, validates data, checks permissions, and coordinates application operations.

### Architectural Principles

- Object-Oriented Programming.
- MVC separation of concerns.
- Front Controller.
- Centralized routing.
- Apache `mod_rewrite` and clean URLs.
- Standardized CRUD actions:
  `index`, `create`, `store`, `edit`, `update`, `delete`.
- Shared helpers such as `redirect()` and `authorize()`.
- Flash notification management.
- PDO exception handling.
- Error logging with `error_log()`.

---

## 🗄️ Database Design

MySQL is used to centralize administrative, financial, and educational information.

### Main Database Tables

| Table           | Description                                           |
| --------------- | ----------------------------------------------------- |
| `role`          | User roles.                                           |
| `utilisateur`   | Director, secretary, monitor, and candidate accounts. |
| `categorie`     | Driving license categories and base tariffs.          |
| `contrat`       | Candidate training contracts.                         |
| `paiement`      | Contract payments.                                    |
| `depense`       | Driving school expenses.                              |
| `seance`        | Code and Driving sessions.                            |
| `participation` | Session participants and attendance.                  |
| `examen`        | Exams, results, and attempt numbers.                  |
| `vehicule`      | Vehicles and administrative information.              |
| `school_info`   | General driving school information.                   |

### Database Characteristics

- Relationships between main entities.
- Primary and foreign keys.
- Appropriate data types and constraints.
- ENUM values for selected statuses and categories.
- PDO database access.
- Prepared SQL statements.
- Transactions for operations involving multiple database changes.

### Database Design Diagrams

<p align="center">
  <img src="docs/images/mcd-v1.png" alt="Smart Auto-École Conceptual Data Model" width="850">
</p>

<p align="center">
  <img src="docs/images/database.png" alt="Smart Auto-École Database Design" width="850">
</p>

<p align="center">
  <img src="docs/images/err-diagram.png" alt="Smart Auto-École Entity Relationship Diagram" width="850">
</p>

---

## 🛠️ Technologies

| Area            | Technology                      |
| --------------- | ------------------------------- |
| Front-end       | HTML5, CSS3, Vanilla JavaScript |
| Back-end        | PHP 8                           |
| Programming     | Object-Oriented Programming     |
| Database        | MySQL 8                         |
| Data Access     | PDO                             |
| Architecture    | MVC, Front Controller           |
| Web Server      | Apache, `mod_rewrite`           |
| Database Design | MySQL Workbench                 |
| UI Design       | Figma                           |
| Version Control | Git and GitHub                  |

**No front-end or back-end framework is used.**

---

## 📂 Project Structure

The following structure represents the main organization of the application. Some file and folder names may differ according to the actual repository.

```text
smart-auto-ecole/
│
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Views/
│   │   ├── layouts/
│   │   ├── candidats/
│   │   ├── contrats/
│   │   ├── employees/
│   │   ├── vehicules/
│   │   ├── planning/
│   │   ├── exams/
│   │   ├── finance/
│   │   ├── payments/
│   │   ├── profile/
│   │   └── settings/
│   │
│   ├── Core/
│   └── Helpers/
│
├── config/
│
├── database/
│   ├── smart_auto_ecole.sql
│   ├── insertion_data.sql
│   └── alters.sql
│
├── docs/
│   ├── images/
│   ├── 01-Cahier-des-Charges.md
│   ├── 02-Use-Case.md
│   ├── 03-MCD.md
│   ├── 04-MLD.md
│   ├── 05-Dependances-Fonctionnelles.md
│   ├── 06-Dictionnaire-Donnees.md
│   ├── GUIDE_INSTALLATION.md
│   └── architectureMvc.md
│
├── public/
│   ├── css/
│   ├── js/
│   ├── images/
│   ├── uploads/
│   └── index.php
│
├── routes/
│
├── README.md
└── LICENSE
```

---

## 🚀 Installation

### Prerequisites

- PHP 8 or later.
- MySQL 8.
- Apache with `mod_rewrite` enabled.
- XAMPP, Laragon, WAMP, or an equivalent local environment.
- A modern web browser.

### Installation Steps

**1. Clone the repository**

```bash
git clone https://github.com/USERNAME/smart-auto-ecole.git
```

**2. Place the project in your local web directory**

For example:

```text
htdocs/smart-auto-ecole
```

**3. Create the database**

Create a MySQL database named:

```sql
CREATE DATABASE smart_auto_ecole
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

**4. Import the database**

Import the main SQL script provided in the `database/` directory.

Execute additional migration scripts only if they are not already included in the main SQL file.

**5. Configure the application**

Update the database connection settings and `BASE_URL` in the configuration files.

**6. Check upload permissions**

Make sure the `public/uploads/` directory is writable by the web server.

**7. Enable Apache mod_rewrite**

Make sure Apache URL rewriting is enabled and the project directory allows the required `.htaccess` rules.

**8. Start Apache and MySQL**

**9. Open the application**

```text
http://localhost/smart-auto-ecole/public/
```

**10. Complete the initial configuration**

Configure the driving school information and license categories from the Director settings area.

> For detailed instructions and troubleshooting, see [GUIDE_INSTALLATION.md](docs/GUIDE_INSTALLATION.md).

---

## 🔒 Security

The project includes several security practices:

- PDO prepared statements.
- Password hashing with `password_hash()`.
- Password verification with `password_verify()`.
- Server-side role and permission checks.
- HTML output escaping with `htmlspecialchars()`.
- Server-side form validation.
- Uploaded file type and size validation.
- Generated filenames for uploaded files.
- POST requests for sensitive operations.
- Database transactions for multi-step operations.
- Error handling without exposing sensitive technical details in production.

**Before public deployment**, additional checks are recommended for HTTPS, CSRF protection, login rate limiting, folder permissions, and production debug settings.

---

## 📚 Documentation

The `docs/` directory contains the project design and development documentation:

- Requirements specification.
- Use Case diagrams and descriptions.
- Conceptual Data Model (MCD).
- Logical Data Model (MLD).
- Functional dependencies.
- Data dictionary.
- Entity Relationship Diagram.
- UI mockups.
- MVC architecture documentation.
- Routing audit.
- Development journal.
- Application screenshots.

See the [docs directory](docs/) for more details.

---

## 🔮 Future Improvements

Potential improvements for future versions include:

- CSRF protection across all forms.
- Login attempt rate limiting.
- Centralized audit logs.
- Automated unit and integration tests.
- Advanced reports and PDF/Excel exports.
- Candidate notifications and reminders.
- Additional administrative certificates.
- Database query optimization.
- Automated backups.
- REST API integration.
- Mobile application support.
- Multi-school management.

These are possible future enhancements and are not presented as completed features.

---

## 📍 Project Status

**Version 1.0 — Completed**

The main planned modules have been developed and integrated into a centralized web application.

### Development Summary

- [x] Business analysis and requirements.
- [x] Use Case identification.
- [x] Database design.
- [x] MVC architecture and centralized routing.
- [x] Authentication and role management.
- [x] Candidate and employee management.
- [x] Vehicle and contract management.
- [x] Payments and expenses.
- [x] Driving lessons and planning.
- [x] Exam management.
- [x] Role-based dashboards.
- [x] Profile management.
- [x] Director settings.
- [x] Search and filtering.
- [x] Administrative documents and printing.
- [x] Responsive interface.

### What I Learned

This project allowed me to put into practice the knowledge acquired during my first year of web development training.

It helped me understand how to:

- Analyze a business model before starting development.
- Identify actors, requirements, and Use Cases.
- Design and organize a relational database.
- Apply Object-Oriented Programming with PHP.
- Structure a web application using MVC.
- Implement authentication and role-based authorization.
- Connect front-end technologies with a PHP/MySQL back-end.
- Test, debug, and improve application features.

Smart Auto-École represents an important step in my journey toward becoming a Full-Stack Web Developer.

---

## 👩‍💻 Author

**Nora Elayane**

Personal project developed as part of my Full-Stack Web Development learning journey at CMC.

---

## 📄 License

This project is distributed under the **MIT License**.
