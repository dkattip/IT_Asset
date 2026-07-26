# Database Migration

## What is this?

This SQL file creates/updates the database for the IT Asset Management system.

## When to use?

| Scenario | What happens |
|----------|-------------|
| **Fresh install** | Creates all 13 tables |
| **Production update** | Adds only missing tables, existing data untouched |

## How to run?

### Option 1: Setup GUI (Recommended)
```
http://localhost/it_asset/setup/install.php
```
Just fill the form and click Run Setup — handles everything automatically.

### Option 2: phpMyAdmin
1. Open phpMyAdmin (`http://localhost/phpmyadmin`)
2. Select database `it_assets_management`
3. Click **Import** tab
4. Choose `database/migration.sql`
5. Click **Go**

### Option 3: Command Line
```bash
mysql -u root it_assets_management < migration.sql
```

## Tables

| # | Table | Purpose |
|---|-------|---------|
| 1 | `users` | Admin/user accounts |
| 2 | `laptops` | Laptop assets |
| 3 | `desktops` | Desktop assets |
| 4 | `printers` | Printer assets |
| 5 | `networks` | Network devices |
| 6 | `av_systems` | AV/display devices |
| 7 | `asset_assignments` | Who has what |
| 8 | `asset_acceptances` | Condition on handover |
| 9 | `asset_tracking` | Movement history |
| 10 | `activity_logs` | Audit trail |
| 11 | `notifications` | In-app notifications |
| 12 | `toner_management` | Toner stock |
| 13 | `import_logs` | CSV import history |

## Safety

- Uses `CREATE TABLE IF NOT EXISTS` — will **never** overwrite existing tables
- Uses `SET FOREIGN_KEY_CHECKS = 0` — safe to run in any order
- Zero data loss on production
