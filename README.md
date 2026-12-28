# ECOAGRI – Smart Eco-Agriculture Platform

## Overview
ECOAGRI is a web-based platform for sustainable agriculture management. It connects users, waste management and auctions, and advice publications with replies.

This project was developed at **Esprit School of Engineering – Tunisia** (Academic Year 2026–2027).

## Features
- User registration and authentication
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
- `app/Views/marketplace/` : Marketplace-specific pages and layout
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
3. Copy `app/config/config.example.php` to `app/config/config.php` and configure the database
4. Import `database/schema.sql` in phpMyAdmin
5. Run `php database/migrate.php` from the project root
6. Open `http://localhost/Esprit-PI-2A11-AU-ECOAGRI-/`

## Acknowledgments
Thanks to our tutors at Esprit School of Engineering for their guidance and support.

## Marketplace setup
The additive migration extends the existing shared database. It does not create demonstration accounts or listings unless run with the explicit `--seed-demo` option.

```bash
php database/migrate.php
```

The Marketplace is available at `/marketplace` and shares the platform's database, sessions, and sign-in flow.

