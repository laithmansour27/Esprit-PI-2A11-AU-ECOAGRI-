# ECOAGRI – Smart Eco-Agriculture Platform

## Overview
ECOAGRI is a web-based platform for sustainable agriculture management. It connects users, waste management and auctions, and advice publications with replies.

This project was developed at **Esprit School of Engineering – Tunisia** (Academic Year 2026–2027).

## Features
- User registration and authentication
- Registration saves a Tunisian phone number and governorate; new public accounts receive the farmer role, while administrators manage role changes
- Waste management and auctions
- Publications management (add, edit, delete, list)
- Replies management for each publication
- Irrigation management with parcel-based records; farmers manage their operations, advisers have read-only access, and administrators manage water sources
- Agricultural Marketplace with product listings, orders, auctions, favorites, and seller reviews
- Dashboard for administration
- Responsive front office and back office

## Tech Stack

### Frontend
- HTML5
- CSS3
- JavaScript

### Backend
- PHP 8

### Database
- MySQL

### Development Tools
- Git
- GitHub
- Visual Studio Code
- XAMPP / Apache Server

## Architecture
The application follows a **Client-Server Architecture** based on the **MVC (Model-View-Controller)** pattern.

### Model
Handles database operations using MySQL.

### View
Manages the user interface using HTML, CSS, and JavaScript.

### Controller
Handles business logic and communication between the Model and View using PHP.

### Workflow
1. The user interacts with the interface
2. The request is sent to the Controller
3. The Controller processes the logic
4. The Model accesses the database
5. The response is returned to the user

### Project Structure
- `app/` : shared MVC application, controllers, models, and views
- `app/Views/marketplace/` : Marketplace views rendered in the ECOAGRI site shell
- `..\marketplace\` : original standalone Marketplace application
- `database/` : shared schema and Marketplace migration
- `public/` : front controller and static assets

## Contributors
- Ons Sahli ([@ons7vd](https://github.com/ons7vd))
- Laith Mansour ([@laithmansour27](https://github.com/laithmansour27))
- Emna Cheikh
- Sami Klouz
- Med Amine Khlifi
- Yassine Tijeni

## Academic Context
Developed as part of the PI – 2nd Year Engineering Program at **Esprit School of Engineering – Tunisia**
PI – 2A11 | Academic Year 2026–2027

## Getting Started

### Installation
```bash
git clone https://github.com/laithmansour27/Esprit-PI-2A11-AU-ECOAGRI-.git
cd Esprit-PI-2A11-AU-ECOAGRI-
```

### Run
1. Place the project in `C:\xampp\htdocs`
2. Start Apache and MySQL from XAMPP
3. In phpMyAdmin, import `database/ecoagri.sql` from the server home page. It creates the `ecoagri` database and includes the complete schema, Marketplace tables, migrations, and required reference data. Do not import `schema.sql` as well.
4. Open `http://localhost/Esprit-PI-2A11-AU-ECOAGRI-/` and register an account.

The committed example configuration already uses the default XAMPP settings (`localhost`, MySQL user `root`, no password, database `ecoagri`), so no separate configuration or migration command is needed for a standard XAMPP installation. If MySQL credentials differ, copy `app/config/config.example.php` to `app/config/config.php` and update its connection settings.

The import contains the schema and reference lists, not user accounts or business records. Use a separate SQL backup to transfer existing accounts, listings, orders, or farm data.

Public registration stores the user's Tunisian phone number and governorate. Public accounts start with the farmer role; an administrator assigns other roles.

For a local demonstration, run `php database/migrate.php --seed-demo` after configuring the database. This safely adds linked, repeatable sample records for the active modules and creates these demo accounts with the password `Passer123!`: `agriculteur@ecoagri.tn`, `agriculteur2@ecoagri.tn`, `acheteur@ecoagri.tn`, `conseiller@ecoagri.tn`, and `admin@ecoagri.tn`. Do not use these known demo credentials in production.

The ignored local `app/config/config.php` enables plaintext password storage only for the instructor's local demonstration. New accounts created in this mode show their password in `utilisateurs.mot_de_passe`; existing hashes cannot be reversed. The committed example config uses password hashing. Never deploy or use plaintext mode with real accounts.

Administrators can browse every connected database table at `/admin/base-de-donnees`. The explorer is read-only, paginates results, and masks password and token values.

## Acknowledgments
Thanks to our tutors at Esprit School of Engineering for their guidance and support.

## Marketplace integration

The Marketplace is served by ECOAGRI at `/marketplace` through the main application router. Signed-in users keep the ECOAGRI sidebar while moving between the catalog, product details, auctions, favorites, and notifications. The original standalone application remains at `C:\xampp\htdocs\marketplace`; the integration uses the main application's `ecoagri` database connection. Fresh installations get the Marketplace tables from `database/ecoagri.sql`; run `database/migrate.php` only when upgrading an existing database.

