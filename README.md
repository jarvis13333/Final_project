# Flower Stock & Freshness Tracking System

A PHP/MySQL web application for florist inventory management with FEFO (First Expired, First Out) stock-out, batch freshness tracking, wastage logging, smart reorder suggestions, purchase orders, analytics, and role-based access (Admin / Staff).

## Requirements

- **PHP** 8.2 or higher
- **MySQL** 5.7+ / MariaDB 10.3+ (utf8mb4)
- **Apache** with `mod_rewrite` (XAMPP recommended)
- Browser with JavaScript enabled (Chart.js, Bootstrap 5)

## Installation (XAMPP)

1. **Place the project**
   - Copy this folder to `C:\xampp\htdocs\Final_project`
   - Or clone/copy so the path matches your Apache document root.

2. **Start services**
   - Open XAMPP Control Panel
   - Start **Apache** and **MySQL**

3. **Import the database**
   - Open [phpMyAdmin](http://localhost/phpmyadmin)
   - Import `database/flower_stock_system.sql`
   - This creates the `flower_stock_system` database, tables, and demo data

4. **Configure database (if needed)**
   - Edit `config/database.php`:
     - `DB_HOST` — default `127.0.0.1`
     - `DB_NAME` — default `flower_stock_system`
     - `DB_USER` — default `root`
     - `DB_PASS` — default empty (XAMPP)
     - `APP_BASE` / `APP_URL` — default `/Final_project` (change if the folder name differs)

5. **Uploads folder**
   - Ensure `uploads/flowers/` exists and is writable by Apache (created automatically on first flower image upload when permissions allow)

6. **Open the app**
   - Visit: [http://localhost/Final_project/](http://localhost/Final_project/)
   - You will be redirected to the login page

## Demo Logins

| Role  | Email                   | Password  |
|-------|-------------------------|-----------|
| Admin | `admin@flowerstock.com` | `admin123` |
| Staff | `staff@flowerstock.com` | `staff123` |

## Feature Overview

### Inventory & Batches
- Flower catalog with categories, images, min/max stock, shelf life
- Stock In (creates batches with unit cost and expiry)
- Stock Out with **FEFO** (earliest expiry first); admin can override
- Stock adjustments and batch detail views
- Freshness status: Fresh / Expiring Soon / Critical / Expired

### Wastage & Reorder
- Record wastage with reason and cost
- Smart reorder based on average daily usage and supplier lead time
- Purchase orders (draft → ordered → received)

### Analytics & Reports (Admin)
- KPIs: current stock, stock in/out, wastage
- Charts: stock movement, wastage by flower
- Flower performance: fast/slow movers, most wasted, highest value
- Financial: inventory value, purchase cost, wastage cost
- Printable reports with CSV export (inventory, movement, batch, freshness, expiry, wastage, supplier, purchase orders)

### Users & Settings (Admin)
- User management (admin/staff, activate/deactivate — no hard delete when history exists)
- Shop info, freshness day thresholds, currency, low-stock notify preference

## Project Structure

```
Final_project/
├── admin/                  # Admin-only modules
│   ├── analytics/
│   ├── batches/
│   ├── categories/
│   ├── flowers/
│   ├── inventory/
│   ├── purchase_orders/
│   ├── reorder/
│   ├── reports/
│   ├── settings/
│   ├── suppliers/
│   ├── users/
│   └── dashboard.php
├── staff/                  # Staff modules (inventory, batches, etc.)
├── public/                 # Login, logout, assets (CSS/JS/images)
├── includes/               # auth, helpers, header/sidebar/footer
├── config/                 # database.php (protected by .htaccess)
├── database/               # flower_stock_system.sql
├── uploads/flowers/        # Flower images
├── .htaccess               # Deny direct access to config/includes
├── index.php               # Entry redirect
└── README.md
```

## Security Notes

- Passwords are stored with PHP `password_hash()` / `password_verify()`
- CSRF tokens on forms; role checks via `requireRole()`
- Direct HTTP access to `config/` and `includes/` is denied via `.htaccess`
- Change demo passwords before any production use

## Tech Stack

- PHP (PDO MySQL), Bootstrap 5, Chart.js, Font Awesome, SweetAlert2
- Custom CSS in `public/assets/css/app.css`

## License

Academic / final-year project use. Adapt as needed for your coursework.
