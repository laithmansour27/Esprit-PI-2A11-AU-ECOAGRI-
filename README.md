# ECOAGRI

**ECOAGRI** is a Tunisian agricultural management and direct marketplace web platform built in **PHP 8+ / MySQL** following a clean **MVC architecture**. It connects farmers (`agriculteur`), buyers (`acheteur`), agricultural advisors (`conseiller`), and administrators (`administrateur`) through a public Front Office and role-based Back Office.

---

## Technologies Used

- **Backend**: PHP 8+ (PDO, prepared statements, sessions, CSRF protection, binary MIME image upload checks)
- **Database**: MySQL / MariaDB (InnoDB, `utf8mb4`)
- **Frontend**: Semantic HTML5, vanilla CSS ([public/assets/css/app.css](public/assets/css/app.css)), vanilla JavaScript ([public/assets/js/](public/assets/js)) — no external build step or CDN JS framework required
- **Server Support**: Apache (via `.htaccess` / XAMPP) or PHP built-in development server

---

## Installation Instructions

1. Clone or place the project folder inside your local web root (for example `htdocs/ecoagri` in XAMPP).
2. Ensure PHP 8+ with extensions `pdo_mysql`, `fileinfo`, `mbstring`, and `openssl` is available.
3. Start **MySQL / MariaDB** and **Apache** (or run the PHP built-in server).
4. Configure the database credentials (see **Database Configuration** below).
5. Initialize and migrate the database (see **Database Migration & Initialization** below).

---

## Database Configuration

1. Copy `app/config/config.example.php` to `app/config/config.php` (`app/config/config.php` is listed in `.gitignore` and must never be committed):
   ```php
   return [
       'db' => [
           'host'    => '127.0.0.1',
           'name'    => 'ecoagri',
           'user'    => 'root',
           'pass'    => '',
           'charset' => 'utf8mb4',
       ],
       'app_name' => 'ECOAGRI',
       'debug'    => true,
   ];
   ```
2. `config.php` provides the shared PDO singleton (`config::getConnexion()`), bridged uniformly by `app/Core/Database.php` (`Database::connection()`).

---

## Database Migration & Initialization

- **Fresh Database Schema**: Import `database/schema.sql` into MySQL/MariaDB (via phpMyAdmin or CLI) to create the `ecoagri` database and base tables.
- **Incremental Migration & Reference Seed**: Run the migration script to ensure all marketplace tables, relational category hierarchies (`marketplace_categories` and `marketplace_sous_categories`), columns, foreign keys, and role/soil seeds are applied safely without overwriting existing records:
  ```bash
  php database/migrate.php
  ```
  *(Under XAMPP without global `php.ini` extensions configured, pass `-n -d extension_dir=<ext_path> -d extension=php_pdo_mysql.dll`.)*

---

## Project Architecture

ECOAGRI follows a strict **MVC separation** with dedicated declaration and implementation layers:

- `index.php` / `public/index.php`: Front controller and entry point (`public/` is the web document root).
- `config.php` & `app/bootstrap.php`: Database singleton accessor, autoloader (`Core/`, `Controllers/`, `Models/`), session initialization, and helpers.
- `app/routes.php`: Centralized route table mapping HTTP `GET`/`POST` routes to Controller actions.
- `app/Core/`: Shared infrastructure (`Auth.php`, `Controller.php`, `Database.php`, `Router.php`, `Session.php`).
- `app/Models/` & `app/Models/impl/`:
  - `app/Models/*.php`: Entity properties, constructors, getters/setters, and static Model facade declarations (no SQL/PDO).
  - `app/Models/impl/*Impl.php`: Prepared SQL queries, joins, transactions, and domain persistence using `Database::connection()`.
- `app/Controllers/` & `app/Controllers/impl/`:
  - Request parsing, CSRF/role/ownership authorization, input/upload validation, Model coordination, redirects, and View rendering (no raw SQL/PDO; `ProductController.php` / `ProductControllerImpl.php` remain as non-PDO compatibility wrappers delegating to `Product`).
- `app/Views/front/` & `app/Views/back/`: Presentation-only HTML templates and shared partials/layouts receiving prepared data from Controllers.
- `public/assets/` & `public/uploads/`: Frontend CSS/JS/SVG assets and gitignored user-uploaded images (`avatars/`, `parcelles/`, `products/`).
- `tests/`: Automated smoke, route, security, parcel, and marketplace regression tests.

---

## How to Run the Application

### Option 1 — XAMPP / Apache
1. Start Apache and MySQL in the XAMPP Control Panel.
2. Open `http://localhost/ecoagri/` (automatically redirects to `public/`).
3. Access routes directly or via `?route=...` fallback when URL rewriting is disabled.

### Option 2 — PHP Built-in Server
From the project root:
```bash
php -S 127.0.0.1:8000 -t public public/index.php
```
Then open `http://127.0.0.1:8000/` in your browser.

---

## Main Features

- **Authentication, Security & RBAC**: Registration (`agriculteur`, `acheteur`, `conseiller`), login (including quick demo access links on `/connexion`), `password_hash()` authentication, session regeneration & inactivity timeout, CSRF tokens on all `POST` actions, and role-based route protection.
- **4-Category Hierarchical Marketplace**:
  - Four main categories (`Produits agricoles`, `Animaux & Élevage`, `Équipements agricoles`, `Déchets & Sous-produits agricoles`) paired with relational product types and customizable `"Autres ..."` options.
  - 4-step Back Office publishing and editing workflow with dynamic category-specific technical attributes, multi-image gallery & primary image management, AI-assisted benchmark pricing (`/marketplace/assistant-prix`), draft/published/reserved/sold statuses, and listing duplication.
  - Front Office catalog (`/marketplace`) with two-step main category → product type pill drilldown, governorate/delegation filters, price/mode/condition filters, product detail pages, seller profiles, favorites, comments/Q&A, and notifications.
- **Transactions, Offers & Auctions**: Direct COD orders with 7-stage status history, price negotiations/offers, and live agricultural auctions with anti-self-bid validation and outbid notifications.
- **Farm, Parcel & Resource Management**: Plots (`parcelles`), crops, tasks calendar, irrigation logs, agricultural expenses, harvests, direct Harvest → Marketplace conversion, waste tracking, and agronomic advice modules.
- **Administration Dashboard**: User & avatar management, seller verification, marketplace category & product type CRUD (`/module?key=categories` / `/admin/categories`), review/comment moderation, and platform analytics/reports.

---

## Verification

- Run PHP syntax check across files: `php -l <file.php>`
- Run isolated route & smoke suite: `php tests/smoke.php`
- Run route & RBAC verification: `php tests/route_audit_test.php`
