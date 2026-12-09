# Flower Stock System

**Freshness Tracking for Florists**

Final Year Project — Kolej Synergy · Programming Department (DKM)

Batch-based perishable inventory for florists: every delivery becomes a tracked batch, sales deduct **FEFO** (first-expired, first-out), and **customers** shop the same live stock through a public storefront (Bloom & Stem).

| | |
|---|---|
| Frontend | HTML5 / CSS3 / JavaScript / Bootstrap 5 / Chart.js / GSAP |
| Backend | PHP 8+ (plain PHP, no Laravel / Composer) |
| Database | MySQL / MariaDB (PDO) |
| Languages | English · Bahasa Melayu · 华语 |
| Deploy | XAMPP · `install.php` one-click init / schema upgrade |
| Cost | RM 0.00 licensing (XAMPP, Chart.js, three owned laptops) |

**Demo accounts**

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@flowerstock.com` | `admin123` |
| Staff | `staff@flowerstock.com` | `staff123` |

Customers register themselves on the storefront (`public/customer_auth.php`).

**Team:** Eng Choon Hao (Group Leader) · Jarvis Ng · Chieng Tee Chen  
**Supervision:** Ms. Nur Hazwani (Supervisor) · Ms. Gevita Chinnaiah (Coordinator)

---

## Table of contents

1. [Problem](#1-problem)  
2. [Scope](#2-scope)  
3. [Core business rules](#3-core-business-rules)  
4. [End-to-end workflow](#4-end-to-end-workflow)  
5. [FEFO sale example](#5-fefo-sale-example)  
6. [Modules](#6-modules)  
7. [Roles](#7-roles)  
8. [Customer journey](#8-customer-journey)  
9. [Order numbers & statuses](#9-order-numbers--statuses)  
10. [Project schedule (Gantt)](#10-project-schedule-gantt)  
11. [Technology & security](#11-technology--security)  
12. [Live demonstration](#12-live-demonstration)  
13. [Verification checklist](#13-verification-checklist)  
14. [Install — local & cPanel](#14-install--local--cpanel)  
15. [Database & migrations](#15-database--migrations)  
16. [Module paths](#16-module-paths)  
17. [Defence slide map](#17-defence-slide-map)  
18. [中文概要](#18-中文概要)

---

## 1. Problem

A single “total stems” number hides which delivery expires today.

| # | Pain | Result |
|---|------|--------|
| 01 | Invisible batches | Separate deliveries merge into one total |
| 02 | No daily freshness gate | Near-expiry stems can still be sold without a morning check |
| 03 | Untraced loss | Wastage and returns lack batch-level cost |

Flower Stock System keeps **batch identity**, **FEFO deduction**, and **Daily Check** as hard rules — not optional reports.

---

## 2. Scope

### In this build

| Area | What ships |
|------|------------|
| Roles | **Admin** · **Staff** (back office) · **Customer** (storefront account) |
| Catalog & stock | Flowers, categories, bouquets (BOM), suppliers, PO receiving, batches, QR labels |
| Freshness | % freshness bar, Daily Check gate, wastage logs |
| Order Center | Walk-in sales · Preorders (soft reserve) · Online orders & delivery · Customer profiles |
| Customer storefront | Arch portal → shop · product · favorites · cart · checkout · order track (EN / MS / ZH) |
| Smart tools | Smart reorder, read-only what-if, Insights / reports / Profit & COGS |
| Admin | Users, settings, audit log, CSV export, demo seed, system tests |

### Out of scope

| Area | Note |
|------|------|
| Payment gateway | No online card / e-wallet processing |
| Courier API | Delivery status is manual inside Order Center |
| Native mobile app | Responsive web only |
| Payroll / accounts | Focused on flower stock and orders |
| ML forecasting | Rules-based reorder (Z / σ / lead time), not trained models |

---

## 3. Core business rules

1. **Freshness %** = remaining days ÷ shelf-life days × 100  
   Defaults (Settings): Fresh **>50** · Expiring **21–50** · Critical **1–20** · Expired **≤0**
2. **Available stock** = on hand − soft reservations · expired batches are not sellable  
   Shop catalogue and counter menus both use this available qty.
3. **Sales / stock-out** deduct earliest usable expiry first (**FEFO**); Admin may override and pick a later batch.
4. **Bouquet buildable qty** = min over components of ⌊available ÷ stems per bouquet⌋
5. **Gross profit** = revenue − COGS  
   **COGS** = Σ(sold − returned) × batch purchase price  
   Profit after wastage = gross − wastage cost
6. **Smart reorder** = weighted recent demand × weekday index  
   Safety stock = Z × σ × √lead time  
   Net stock = on hand + inbound − reserved · capped by shelf life  
   Status bands: **Required** at reorder point · **Soon** just above it

---

## 4. End-to-end workflow

```
A · SUPPLY
  Master data (flowers / categories / suppliers / bouquets)
        ↓
  Raise PO (draft → ordered)
        ↓
  QC receive — Accept? ──No──→ reject line (+ supplier reject rate)
        │ Yes
        ↓
  Open batch (receive date · unit cost · expiry · DO No.)
        ↓
  Inventory on hand ↑ · freshness % live

B · GATE
  Daily Check done today?
        │ No → block walk-in / stock-out / preorder fulfill / stocktake complete
        │ Yes → unlock selling (photos + batch grades allowed)

C · THREE SALES CHANNELS
  ┌─ Walk-in: New Sale → FEFO deduct → return / Admin void / receipt
  ├─ Preorder: Reserve (soft hold) → Fulfill → Sale  |  Cancel → release hold
  └─ Customer online: Arch → Shop → cart → checkout
                      → Order Center Pending → Admin confirm → FEFO

D · CLOSE LOOP
  Wastage (batch cost) → Stocktake (Admin completes)
        → Smart Reorder + What-if → next PO → Insights / CSV / audit
```

---

## 5. FEFO sale example

Sale of **24 stems** (earliest usable expiry first; expired skipped unless Admin overrides):

| Batch | Expiry | On Hand | Taken | Outcome |
|-------|--------|---------|-------|---------|
| Rose A | 28 Nov | 10 stems | 10 stems | Rose A cleared |
| Rose B | 2 Dec | 20 stems | 14 stems | Rose B keeps 6 |
| Rose C | Expired | 8 stems | 0 stems | Rose C untouched |

- **Available stock** = on hand − soft reservations; expired batches never enter normal FEFO.  
- After the sale: 24 stems taken (10 from A + 14 from B).  
- **Admin override** only: Staff always follow FEFO.

---

## 6. Modules

### Dashboard
KPI cards (total / low / expiring / near-expiry cost), stock-movement chart (in / out / wastage), freshness distribution, Daily Check reminder banner, shortcuts to reorder and inventory.

### Daily Check
Mandatory morning freshness confirmation. Until done, selling, stock-out, preorder fulfill, and stocktake complete stay blocked. Supports on-site photos and multiple submissions per day (history kept).

### Catalog — Flowers, Categories, Bouquets
- **Flowers:** image, category, fresh-cut / artificial, shelf life, min/max, cost & sell price, EN/MS/ZH names  
- **Categories:** create / edit / enable / disable  
- **Bouquets:** multi-flower BOM, auto buildable qty, multilingual names; Staff may edit; delete is Admin-only  
- Artificial flowers skip expiry tracking (non-perishable)

### Inventory Management
Hub tabs: **Batches** · **Stocktake** · **Wastage**.

| Action | Behaviour |
|--------|-----------|
| Stock In / Delivery | Full page form; supplier, DO No., delivery date → new batch |
| Stock Out | Default FEFO; Admin may override batch |
| Adjust | Manual quantity correction with reason |
| Batch detail | Freshness %, movement log, wastage links, **QR label print** |
| Stocktake | Create → count lines → **Admin completes**; variance & accuracy; optional adjustments |
| Wastage | Qty + reason + batch cost; feeds reorder demand and reports |

### Order Center
Four tabs in one hub (`orders_hub` → sales / preorders / orders / customers):

| Tab | Behaviour |
|-----|-----------|
| Walk-in Sales | Counter checkout · FEFO · return (restock or scrap) · Admin void · receipt |
| Preorders | Soft-reserve stems/bouquets · fulfill → sale at agreed total · cancel releases hold |
| Online Orders & Delivery | From storefront · Pending → Confirmed → Preparing → Out → Delivered / Cancelled |
| Customers | Profiles used by preorders and counter sales |

### Procurement
- **Smart Reorder** — Required / Soon bands; batch-create POs; **What-if** simulator (Admin, read-only: 7 / 14 / 30 day horizons, zero mutation)  
- **Purchase Orders** — draft → ordered → line QC (accept / reject / **partial**) → cancel  
- **Suppliers** — lead time, contacts; reject rate feeds supplier reports

### Insights & Reports
Unified Insights entry: stock movement, wastage, freshness, expiry, suppliers, procurement, online orders, **Profit / COGS** (Admin). CSV export.

### Settings, Users, Audit, Tools
- Shop profile, freshness % thresholds, currency, force Daily Check, service-level Z, preorder reminder days, storefront near-expiry highlight  
- Admin-only: user accounts (Admin / Staff), audit trail, load demo data, system self-tests (`admin/tests/`)

### Notifications
Bell alerts for low stock, near-expiry, and related shop attention items.

---

## 7. Roles

Three actors: **Admin** and **Staff** share the back office; **Customer** uses only the public shop.

| Capability | Admin | Staff | Customer |
|------------|:-----:|:-----:|:--------:|
| Daily ops (stock in/out, Daily Check, wastage, walk-in sales, preorders, stocktake count) | ✓ | ✓ | ✗ |
| Master data (flowers, categories, bouquets, suppliers) | ✓ | ✓ (cannot delete bouquets / deactivate flowers as Admin-only flags apply) | ✗ |
| View online orders | ✓ | ✓ | own orders via Track |
| Confirm / cancel / prepare online orders | ✓ | ✗ | ✗ |
| Void sales · complete stocktake · FEFO override | ✓ | ✗ | ✗ |
| Purchase orders · analytics · profit · CSV | ✓ | ✗ | ✗ |
| Users · settings · audit · system tests · demo seed | ✓ | ✗ | ✗ |
| Browse shop · favorites · cart · checkout · track order | preview* | preview* | ✓ |
| Customer register / sign-in | ✗ | ✗ | ✓ |

\* Staff/Admin can open **View Storefront** to preview the shop; shopping accounts are customer-only.  
Staff login: `public/login.php` · Customer login: `public/customer_auth.php`.

---

## 8. Customer journey

Customers are a **third role**, separate from Admin / Staff.

| Step | What the customer does | Path |
|------|------------------------|------|
| 1 Enter | Garden arch portal → Enter the Garden (fade into shop) | `public/arch.php` |
| 2 Browse | Search, category / price / type filters, sort, EN·MS·ZH | `public/storefront.php` |
| 3 Detail | Product page, stock / near-expiry cues, notify-me when OOS | `public/product.php` |
| 4 Save | Favorites (heart) | `public/favorites.php` |
| 5 Account | Register / Sign In (name, email, optional phone, password) | `public/customer_auth.php` |
| 6 Cart | Add stems / bouquets; qty respects available stock | `public/cart.php` |
| 7 Checkout | Place online order (no payment gateway) | `public/checkout.php` |
| 8 Track | Track Order by order no. / contact | `public/order_track.php` |

Online orders land in **Order Center → Online Orders & Delivery**. Admin confirms → FEFO deducts.  
Available qty on the shop already subtracts soft reservations.

---

## 9. Order numbers & statuses

| Type | Prefix | Typical statuses |
|------|--------|------------------|
| Walk-in sale | `SL-YYYY-NNNN` | Completed · Returned · Voided |
| Preorder | `PR-YYYY-NNNN` | Reserved · Fulfilled · Cancelled |
| Online order | `SO-YYYY-NNNN` | Pending · Confirmed · Preparing · Out for delivery · Delivered · Cancelled |

Batch codes are generated on Stock In (e.g. delivery / flower-based codes with date).

---

## 10. Project schedule (Gantt)

12-week plan · **T1–T6** · all three members assigned to every stage.

| Phase | Work packages | Weeks (approx.) |
|-------|---------------|-----------------|
| **T1 Analysis** | Requirements workshop · research & use cases | W1–W2 |
| **T2 Documentation** | Proposal & SRS · slide outline / planning | W2–W4 |
| **T3 Pre-production** | XAMPP · DB schema · Git | W4–W5 |
| **T4 Production** | Batches / freshness / FEFO · Daily Check / inventory · Order Center / preorders · customer shop / arch · reorder / what-if / reports | W5–W10 |
| **T5 Testing** | Unit tests · UAT · bugfix | W9–W11 |
| **T6 Finalization** | Docs · defence · submission | W11–W12 |

**Milestones**

| ID | When | Meaning |
|----|------|---------|
| M1 Proposal | End of W3 | Proposal / planning locked |
| M2 Core FEFO | End of W6 | FEFO core algorithm prototype complete |
| M3 Storefront | End of W10 | Customer shop / arch channel ready |
| M4 Defence | End of W12 | Defence & submission |

Colour legend used in the walkthrough deck: Analysis / Docs · Build / Test · Core production · Finalization / Milestone.

---

## 11. Technology & security

| Layer | Choice |
|-------|--------|
| Browser & UI | Bootstrap 5, Chart.js, GSAP (arch enter transition), custom CSS |
| Server & data | PHP 8 PDO · MySQL / MariaDB on XAMPP |
| i18n | EN / MS / ZH — PHP `t()` / `localizedRowValue()` + front-end helper |
| Security | `password_hash` · CSRF tokens · role-gated menus · blocked folders · stock changes in transactions |
| Path detection | `config/database.php` auto-detects `APP_BASE` from folder under web root |

`install.php` creates DB / imports schema / upgrades Bloom features (`schema_version` + `ensureSchema()` on login).  
Automated checks: `admin/tests/` (run inside a transaction, then roll back).  
CLI migrate helper: `database/run_migrate.php`.

---

## 12. Live demonstration

| Stop | Screen | Show |
|------|--------|------|
| 01 | Daily Check | Confirm freshness before selling |
| 02 | Receive | Open PO, QC accept lines, land a batch |
| 03 | Walk-in Sale | FEFO split across earliest batches |
| 04 | Customer shop | Arch → browse → cart → place online order |
| 05 | Confirm | Admin confirms online order → FEFO deduct |
| 06 | Reorder / Report | Smart suggestion + what-if · Insights / CSV |

---

## 13. Verification checklist

1. **Receive batch** — quantity, unit cost, receive date, expiry created  
2. **Sell across batches** — FEFO takes earliest usable expiry first  
3. **Daily Check gate** — sales blocked until today’s check is done  
4. **Soft reservation** — preorder holds stock without deducting yet  
5. **Customer checkout** — online order appears in Order Center for Admin confirm  
6. **Safe simulation** — closing what-if leaves every live stock figure unchanged  

---

## 14. Install — local & cPanel

### Local (XAMPP)

1. Place project under `htdocs` (e.g. `C:\xampp\htdocs\Final_project`)  
2. Start **Apache** + **MySQL**  
3. Open `http://localhost/Final_project/install.php`  
4. Sign in with a demo account above  

Default `config/database.php` for local:

```php
DB_HOST = '127.0.0.1'
DB_NAME = 'flower_stock_system'
DB_USER = 'root'
DB_PASS = ''
```

### cPanel / shared hosting

1. Create a MySQL database and user in cPanel (name often has an account prefix)  
2. Update `config/database.php`: `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`  
3. Upload project files (folder name only changes the URL path — `APP_BASE` is auto-detected)  
4. Run `install.php` **or** import `database/flower_stock_system.sql` via phpMyAdmin  
5. Change demo passwords (or remove demo users) before going live  
6. Delete or protect `install.php` after setup  
7. Do **not** upload local `[TEST]` seed rows unless you intend to keep them  

---

## 15. Database & migrations

| File | Purpose |
|------|---------|
| `database/flower_stock_system.sql` | Baseline schema + seed |
| `database/migrate_bloom_features.sql` | Bloom feature upgrades |
| `database/migrate_customer_orders.sql` | Customer / online orders |
| `database/migrate_artificial_flowers.sql` | Artificial / non-perishable flowers |
| `database/migrate_do_number.sql` | Supplier DO No. on receiving |
| `database/fix_bouquet_zh_names.sql` | Repair corrupted ZH bouquet names |
| `database/seed_order_center_test.sql` | Optional `[TEST]` Order Center rows |
| `database/run_migrate.php` | CLI migrate runner |

Runtime schema gate: `ensureSchema()` on login uses `schema_version`.

---

## 16. Module paths

| Module | Path |
|--------|------|
| Dashboard | `admin/dashboard.php` · `staff/dashboard.php` |
| Daily Check | `admin/daily_check/` |
| Flowers / categories | `admin/flowers/` · `admin/categories/` |
| Bouquets | `admin/bouquets/` · `staff/bouquets/` |
| Inventory hub | `admin/inventory_hub/` · `admin/stock/` · `admin/batches/` · `admin/inventory/` |
| Freshness view | `admin/freshness/` |
| Order Center | `admin/orders_hub/` · `admin/sales/` · `admin/preorders/` · `admin/orders/` · `admin/customers/` |
| Customer storefront | `public/arch.php` · `public/storefront.php` · `public/product.php` · `public/favorites.php` · `public/cart.php` · `public/checkout.php` · `public/customer_auth.php` · `public/customer_logout.php` · `public/order_track.php` |
| Staff / customer auth | `public/login.php` · `public/logout.php` |
| Procurement | `admin/procurement/` · `admin/purchase_orders/` · `admin/suppliers/` · `admin/reorder/` |
| Wastage / stocktake | `admin/wastage/` · `admin/stocktake/` |
| Insights / reports / analytics | `admin/insights/` · `admin/reports/` · `admin/analytics/` |
| Settings / users / audit / tests | `admin/settings/` · `admin/users/` · `admin/audit/` · `admin/tests/` |
| Config | `config/database.php` |
| Install | `install.php` |

---

## 17. Defence slide map

Walkthrough deck (**10 slides**) aligns with this README:

| Slide | Title | README section |
|------:|-------|----------------|
| 01 | Introduction — Flower Stock System | Header |
| 02 | Team Members | Header (team) |
| 03 | Problem & Objective (3 + 3) | §1 · §3 |
| 04 | Flow Chart | §4 |
| 05 | Project Scope | §2 |
| 06 | Project Function | §6 modules · live screens |
| 07 | Costing | §11 (licence cost) |
| 08 | Project Function | §6 four function groups |
| 09 | Gantt Chart | §10 |
| 10 | Conclusion | Summary · Thank You |

---

## 18. 中文概要

**Flower Stock System（鲜花库存与新鲜度追踪系统）** 是面向花店的期末项目：按**批次**管入库与过期，按 **FEFO（先到期先出）** 扣库存，并用 **Daily Check** 作为当日开卖门控。

- **三角色：** 管理员 Admin、店员 Staff、顾客 Customer（商城账号，与员工登录分离）  
- **订单中心：** 门店销售 `SL-`、预订单 `PR-`（软预留）、线上订单 `SO-`、顾客资料  
- **顾客端：** 拱门入口 → 商城浏览 / 收藏 / 购物车 / 结账 / 订单追踪（英 / 马 / 中）  
- **采购闭环：** 采购单 → 收货质检 → 批次 → 智能补货 / What-if → 报表与利润  
- **技术：** PHP 8 + MySQL + Bootstrap / Chart.js / GSAP，XAMPP 本地或 cPanel 部署  

演示账号见文首表格；上线前请修改密码并保护或删除 `install.php`。
