# IT Asset Management System

A complete IT asset tracking and management system built with PHP and MySQL. Track laptops, desktops, printers, network devices, and AV systems with full assignment, acceptance, and audit trail support.

## Features

- **Asset Management** — Laptops, Desktops, Printers, Network Devices, AV Systems
- **Asset Assignment** — Assign assets to users with email notifications and token-based acceptance
- **Condition Tracking** — Record device condition (screen, keyboard, body, ports) on handover
- **Toner Management** — Track printer toner stock, expiry, and costs
- **Audit Logs** — Full activity trail with IP logging
- **Notifications** — Real-time in-app notifications
- **Reports & Export** — CSV export, department-wise reports
- **Backup & Restore** — Database backup and restore from the admin panel
- **Role-Based Access** — Admin and User roles

## Requirements

- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP 8.x)
- Modern web browser

## Quick Setup (One-Click)

1. Clone or download this repository
2. Copy the project folder to `C:\xampp\htdocs\it_asset\`
3. Start **Apache** and **MySQL** from XAMPP Control Panel
4. Open in browser:
   ```
   http://localhost/it_asset/setup/install.php
   ```
5. Fill in the form (DB credentials + admin account)
6. Click **Run Setup**
7. Login at `http://localhost/it_asset/login.php`

## Manual Setup

1. Create database `it_assets_management` in phpMyAdmin
2. Import `database/migration.sql`
3. Copy `.env.example` to `.env` and update DB credentials
4. Create an admin user or run:
   ```sql
   INSERT INTO users (username, password, full_name, email, role)
   VALUES ('admin', '$2y$10$...', 'Administrator', 'admin@example.com', 'admin');
   ```
   Generate hash with: `php -r "echo password_hash('your_password', PASSWORD_DEFAULT);"`

## Project Structure

```
it_asset/
├── api/                    # API endpoints (notifications, assignments)
├── av/                     # AV systems module
├── backups/                # Database backups (auto-generated)
├── config/                 # Database, security, email config
├── database/               # Migration SQL
├── desktops/               # Desktops module
├── includes/               # Header, footer, shared templates
├── laptops/                # Laptops module
├── networks/               # Network devices module
├── printers/               # Printers + toner management
├── setup/                  # One-click installer
├── templates/              # Reusable templates
├── .env.example            # Environment config template
├── .gitignore              # Git ignore rules
├── index.php               # Dashboard
├── login.php               # Login page
├── users.php               # User management (admin)
├── assignments.php         # Asset assignments
├── reports.php             # Reports & export
├── backup.php              # Backup & restore
├── audit_logs.php          # Activity logs
└── notifications.php       # Notifications center
```

## Default Credentials

After running setup, use the credentials you set during installation.

## Tech Stack

- **Backend:** PHP 8.x
- **Database:** MySQL
- **Frontend:** Bootstrap 5, Bootstrap Icons, Chart.js
- **Server:** Apache (XAMPP)
