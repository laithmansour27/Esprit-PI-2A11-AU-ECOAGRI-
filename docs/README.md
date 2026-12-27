# ECOAGRI

**ECOAGRI Marketplace** is a Tunisian agricultural trading platform built in **PHP 8+ / MySQL** following an **MVC architecture**. It provides public agricultural listings and buyer-facing Marketplace interactions; dashboard and administration pages are not included.

---

## Technologies Used

- **Backend**: PHP 8+ (PDO, prepared statements, sessions, CSRF protection, binary MIME image upload checks)
- **Database**: MySQL / MariaDB (InnoDB, `utf8mb4`)
- **Frontend**: Semantic HTML5 with standalone vanilla CSS and JavaScript files under `public/assets/` — no external build step or CDN JavaScript framework required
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

1. Copy `app/Core/config.example.php` to `app/Core/config.php`; keep local credentials out of version control:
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
2. The root `config.php` provides the shared PDO singleton (`config::getConnexion()`), bridged uniformly by `app/Core/Database.php` (`Database::connection()`).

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
- `app/Core/`: Shared infrastructure, bootstrap/helpers, and routes.
- `app/Features/Controllers/MarketplaceController.php`: Marketplace and authentication request handling, validation, authorization, and view rendering.
- `app/Features/Controllers/MarketplaceApiController.php`: JSON API endpoints.
- `app/Features/Models/MarketplaceModel.php`: Marketplace persistence model.
- `app/Features/Views/marketplace.php`: Main Marketplace page template.
- `app/Features/Views/marketplace.php`: All Marketplace page templates and shared layout in one view file.
- `database/`: Database schema and migration scripts.
- `docs/`: Project documentation.
- `public/assets/css/` and `public/assets/js/`: Frontend styles and interactions; `public/uploads/` retains user-uploaded marketplace images.
- `public/index.php`: Front controller and entry point (`public/` is the web document root).

---

## How to Run the Application

The active application is Marketplace-only: the root URL opens `/marketplace`. Dashboard and administration pages and routes have been removed. Database tables and existing uploads are retained; this cleanup removes application files, not stored user data.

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

- **Authentication & Security**: Seller and buyer registration and login, `password_hash()` authentication, session regeneration & inactivity timeout, CSRF tokens on all `POST` actions, and role checks for buyer interactions.
- **4-Category Hierarchical Marketplace**:
  - Four main categories (`Produits agricoles`, `Animaux & Élevage`, `Équipements agricoles`, `Déchets & Sous-produits agricoles`) paired with relational product types and customizable `"Autres ..."` options.
  - Public catalog (`/marketplace`) with main-category → product-type filtering, governorate/delegation filters, price/mode/condition filters, product detail pages, seller profiles, favorites, comments/Q&A, and notifications.
- **Transactions, Offers & Auctions**: Direct COD orders with 7-stage status history, price negotiations/offers, and live agricultural auctions with anti-self-bid validation and outbid notifications.

---

## Verification

- Run PHP syntax checks on changed files with `php -l <file.php>`.
