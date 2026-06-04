# Atlas — Employee Attendance (Laravel 11)

A clean Laravel 11 port of the Atlas attendance system. Manages employees, shifts, and attendance with bulk CSV import (preview + validation) and night-shift aware calculations.

## Features

- 📊 **Dashboard** with KPIs and a 7-day attendance trend chart
- 👥 **Employees** CRUD with department, designation, shift assignment
- 🕐 **Shifts** with night-shift support (end < start ⇒ next day)
- 📋 **Attendance list** filterable by date range, employee, status
- ⬆️ **Bulk CSV import** with full validation preview before save
  - Detects unknown employees, missing shifts, invalid dates/times
  - Flags duplicates that will overwrite existing rows
  - Expands `date_from → date_to` ranges into per-day records
- 🌙 **Night-shift logic**: if `check_out < check_in`, treated as next day
- ⏱️ Auto-computed `total_hours`, `overtime_hours`, `is_late`, `is_early_exit`

## Tech stack

- **Laravel 11** (PHP 8.2+)
- **MySQL** (or any DB Laravel supports — adjust `.env`)
- **Tailwind CSS** via CDN (no build step needed)
- **league/csv** for fast CSV parsing
- **Blade** templates with components (`<x-layout>`)

## Setup

```bash
# 1. Install deps
composer install

# 2. Configure environment
cp .env.example .env
php artisan key:generate

# 3. Edit .env — set your MySQL credentials
#    DB_DATABASE=atlas
#    DB_USERNAME=root
#    DB_PASSWORD=

# 4. Create the database (in MySQL)
#    CREATE DATABASE atlas CHARACTER SET utf8mb4;

# 5. Run migrations + seed sample shifts/employees/users
php artisan migrate --seed

# 6. Start the dev server
php artisan serve
# → http://localhost:8000
```

## Authentication

This project has built-in authentication. 

### Default Login Credentials
After running the migrations with seeders, you can use the following accounts:

* **Admin User:**
  * **Email:** `admin@atlas.com`
  * **Password:** `password123`
* **Regular User:**
  * **Email:** `user@atlas.com`
  * **Password:** `password123`


## Folder structure

```
app/
├── Http/Controllers/
│   ├── DashboardController.php
│   ├── EmployeeController.php
│   ├── ShiftController.php
│   ├── AttendanceController.php
│   └── BulkImportController.php
├── Models/
│   ├── Employee.php
│   ├── Shift.php
│   └── Attendance.php
└── Services/
    ├── AttendanceCalculator.php   ← business logic (night shifts, OT, late)
    └── CsvImporter.php             ← parse + validate + save CSV

database/migrations/                ← shifts, employees, attendance tables
database/seeders/DatabaseSeeder.php ← sample data

resources/views/
├── components/layout.blade.php     ← shared sidebar + header
├── dashboard.blade.php
├── employees/{index,form}.blade.php
├── shifts/index.blade.php
├── attendance/index.blade.php
└── import/{upload,preview,done}.blade.php

routes/web.php                       ← all routes
```

## CSV format

```csv
employee_code,date_from,date_to,check_in,check_out,status
AS0001,2026-04-25,2026-04-25,09:00:00,18:00:00,present
AS0002,2026-04-25,2026-04-30,09:15:00,18:30:00,present
AS0003,2026-04-25,2026-04-25,,,leave
```

Download a sample from the **Bulk Import → Download sample** button.

## Hosting

- **Local**: XAMPP, Laragon, Herd, or `php artisan serve`
- **Shared hosting**: point document root to `public/` directory
- **VPS**: standard Nginx + PHP-FPM setup

## License

MIT — do whatever you want.
