# Spark Gym — Management Website

A premium, Hulk-themed gym management system built with **Core PHP (PDO)**, **MySQL**, **Bootstrap 5**, jQuery/AJAX, DataTables, SweetAlert2, Chart.js, Font Awesome, and AOS.

## Fresh Setup (recommended — new database name to avoid any old-schema conflicts)

This version uses a **new database name: `gym_management_db`**. If you had `spark_gym` or `sparkgym_db` installed before, it's completely separate now — no conflicts, no need to touch old databases at all.

1. **Import the database**
   - In phpMyAdmin, go to **Import** → select `database/gym_management_db.sql` → **Go**
   - This single file creates the `gym_management_db` database and all tables + sample data automatically.
   - Safe to re-import later too — it clears its own tables first before recreating them.

2. **Update database credentials** in `config/db.php` (already set to the new name, just confirm):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'gym_management_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('BASE_URL', 'http://localhost/Spark-Gym');
   ```
   Make sure `BASE_URL` matches exactly where you placed the folder.

3. **Replace the entire project folder** — delete your old `Spark-Gym` folder in `htdocs` completely and copy this new one in. Don't merge/overwrite individual files, since several files changed together.

4. **Set folder permissions** — ensure `assets/uploads/` (and subfolders) are writable by the web server.

5. **Login**
   - URL: `http://localhost/Spark-Gym/login.php`
   - Email: `admin@sparkgym.com`
   - Password: `Admin@123`
   - Change this password from Admin → My Profile after first login.

6. **Requirements**: PHP 8.0+, MySQL 5.7+/MariaDB 10.3+, PDO MySQL extension enabled.

## If you ever see an error page

The system now shows a clear, friendly diagnostic page (not a blank crash) for database errors, explaining exactly what to do. If you see it, it almost always means the database needs a fresh import — just re-import `database/gym_management_db.sql`.

## System Overview

- **Single Admin account** — no trainer logins, no multi-user management.
- **Trainers are content only** — added via Admin → Trainers, shown on the Home/About pages. No salary field, no login, no account.
- **Clients** — full CRUD, optional "Hire Personal Trainer" add-on, and a payment/renewal flow (pick months + payment method, auto-extends expiry, logs full payment history).
- **Leads** — the Contact page only asks for Name, Phone, and Preferred Plan — shown in Admin → Leads for follow-up calls.
- **Currency** — everything is shown in PKR (Rs.).

## Folder Structure

```
Spark-Gym/
├── admin/              # Admin panel (dashboard + all CRUD modules)
│   ├── ajax/            # AJAX handlers for every module
│   └── includes/        # header, sidebar, footer, auth guard
├── assets/
│   ├── css/style.css    # Hulk premium theme (public site)
│   ├── js/main.js        # Frontend interactivity
│   └── uploads/           # banners, gallery, trainers, clients, settings
├── admin/assets/css/admin.css  # Hulk dark admin theme
├── config/               # db.php, config.php
├── database/              # sparkgym_db.sql
├── includes/               # Public site header.php, footer.php
├── functions/                # functions.php (shared helpers)
├── ajax/                     # contact-submit.php, gallery-load.php (public site)
├── index.php / about.php / gallery.php / contact.php
├── login.php / logout.php / forgot-password.php / reset-password.php
└── README.md
```
