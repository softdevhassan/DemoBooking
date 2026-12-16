# DemoBooking — Transport & Logistics Management System (ERP)

**Built by Hassan Ali ([@softdevhassan](https://github.com/softdevhassan))**

Assalam-o-Alaikum! Welcome to **DemoBooking** — a complete, production-ready Transport, Freight & Logistics ERP built with **Laravel 13**, **PHP 8.3+**, **MySQL 8**, **Tailwind CSS 4**, and **Alpine.js**.

I built this repository as a **live demo & starter template** for transport and logistics businesses. Whenever a new client lead comes in, I show them this working system. Once they like the flow, we fork this repository for their company, customize the branding, tax rules, and workflows to match their exact operations, and ship their dedicated software.

If you are checking out my GitHub profile, this project is a good example of how I structure real-world, industry-grade business software — not just basic CRUD pages, but proper accounting, document numbering, tax compliance, and operational workflows.

---

## Why This Project Exists

In Pakistan's transport and goods-forwarding industry (Adda / Goods Transport), most businesses still struggle with manual registers, Excel sheets, or outdated desktop software. DemoBooking digitizes the entire lifecycle from booking a consignment to final party settlement and tax reporting.

---

## Core Business Logic & Modules

Everything in this system is organized around clean, service-layer business logic (`app/Services/`), keeping controllers thin and maintainable.

### 1. Bilty (Consignment Note / Booking)
- **Service & Controller:** `BiltyService`, `BiltyController`
- **What it does:** Handles goods booking from sender (consignor) to receiver (consignee), freight charges, weight/package details, and payment modes.
- **Document Numbering:** Uses `NumberingService` to generate structured, human-readable document codes (`AAYYMMDDNNN`, e.g., `BL261003001`) instead of exposing raw database IDs in URLs.

### 2. Challan (Trip / Manifest)
- **Service & Controller:** `ChallanService`, `ChallanController`
- **What it does:** Groups multiple bilties into a single vehicle trip/manifest, tracking driver, vehicle, route, and trip-level freight/expenses.

### 3. Dispatch & Shipment Tracking
- **Service & Controller:** `DispatchService`, `DispatchController`, `TrackController`
- **What it does:** Manages dispatch status transitions and provides shipment tracking so staff and clients can check where a consignment is.

### 4. Double-Entry Accounting, Party Bills & Settlements
- **Services:** `AccountingService`, `PartyBillService`, `SettlementService`
- **What it does:**
  - Maintains proper party ledgers (customers, brokers, drivers/vehicles).
  - Generates Party Bills with voucher support.
  - Handles full and partial settlements, keeping balances accurate across every transaction.

### 5. SRB (Sindh Revenue Board) Tax Compliance
- **Service:** `SrbService`
- **What it does:** Built-in support for regional sales tax on services (SRB), calculating and tracking tax amounts cleanly for compliant invoicing and reporting.

### 6. Smart Alerts, Global Search & Reports
- **Services & Controllers:** `SmartAlertService`, `AlertController`, `SearchController`, `ReportService`, `ReportController`, `DashboardController`
- **What it does:**
  - **Dashboard:** Real-time operational and financial overview with `Chart.js 4` visualizations.
  - **Smart Alerts:** Proactive notifications for pending actions, overdue items, or operational bottlenecks.
  - **Reports & Exports:** Financial and operational reports with Excel export support (`maatwebsite/excel`).
  - **Universal Print Preview:** Clean, dedicated print views with saved company/brand headers.

### 7. Multi-Brand, Users, Settings & Backups
- **Services & Controllers:** `BrandService`, `BrandController`, `SettingController`, `UserController`, `BackupService`, `BackupController`
- **What it does:**
  - Dynamic branding and system settings.
  - Role/user management.
  - Built-in database backup management (`BackupService`).

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13 (`declare(strict_types=1);` across the codebase)
- **Database:** MySQL 8+ (structured migrations for system, master, accounting, and freight/billing tables)
- **Frontend:** Blade + Alpine.js 3, Tailwind CSS 4, Vite 8
- **UI & Charts:** RemixIcon, Lexend font (`@fontsource/lexend`), Chart.js 4, AOS
- **Exports & Testing:** `maatwebsite/excel`, PHPUnit 12, Playwright

---

## Architecture & Engineering Standards

- **Service-Layer Pattern:** Business rules live in `app/Services/` (`AccountingService`, `BiltyService`, `ChallanService`, `DispatchService`, `PartyBillService`, `SettlementService`, `SrbService`, `ReportService`, `NumberingService`, etc.).
- **Clean URLs (No `/public`):** Configured with root `.htaccess` and `index.php` so the app runs cleanly from the root directory on both local Laragon and shared hosting (e.g., Hostinger).
- **Pagination & Filtering:** List views paginate at 100 entries per page with top search/filter bars and reset links.
- **Security First:** Strict input validation, parameterized Eloquent queries, and environment-based configuration.

---

## Local Setup (Fork & Run)

If you want to run this locally or fork it for a client project:

```powershell
# 1. Clone the repository
git clone https://github.com/softdevhassan/DemoBooking.git
cd DemoBooking

# 2. Install PHP & JS dependencies
composer install
pnpm install

# 3. Setup environment
copy .env.example .env
php artisan key:generate
```

Update `.env` with your MySQL database credentials, then run:

```powershell
# 4. Run migrations & seeders
php artisan migrate --seed

# 5. Build frontend assets
pnpm build
```

If you are using **Laragon**, point your virtual host to the project root and open `http://demobooking.test`.

---

## License

This project is open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
