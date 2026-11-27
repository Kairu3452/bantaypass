# BantayPass Pass Desk

**Secure residential visitor pass point-of-sale, built with Laravel.**
IT0049 Web System Technologies · Midterm Project · *The Complete Point-of-Sale System*
Group: **The Cyber Cipher** · Section TC31 · Prof. Roman Villones

BantayPass is the capstone system of The Cyber Cipher: a visitor access system for condominiums, gated subdivisions and apartment buildings, secured with the AAA model (Authentication, Authorization, Accounting). This midterm build is its **Pass Desk**: the lobby point-of-sale where staff sell visitor passes. It meets every IT0049 requirement (products, customers, staff, record sale, sales history) and adds the security features from the BantayPass proposal.

| IT0049 term | In BantayPass | Example |
|---|---|---|
| Product | **Pass type** sold at the desk | Guest Day Pass ₱50, Visitor Parking ₱60, Contractor Work Permit ₱300 |
| Product stock | **Slots available** for that pass type | Event Hall Guest Pass: 2 slots left |
| Customer | **Visitor** | Grace Tan |
| User | **Staff** (Property Manager / Security Guard) | admin, guard |
| Sale | **Pass issuance**: lowers slots and issues an Ed25519-signed QR pass | Sale #23 · 2 × Pool Guest Pass |

---

## Features

**IT0049 requirements**

- **Product management:** list, search, add, edit, archive and restore pass types, with an uploaded image that is checked, cropped to 640×480, re-encoded and saved under a random name.
- **Customer management:** full CRUD for visitors with input validation (name, email, Philippine mobile number).
- **Staff management:** full CRUD with avatar upload (cropped to 256×256) and bcrypt-hashed passwords. You cannot delete your own account or remove your own admin role, and staff who recorded sales cannot be deleted, so the sales history stays whole.
- **Authentication:** every management page needs a signed-in staff account. Sign-in is by username, and the account locks for a minute after 5 wrong passwords.
- **Record Sale:** choose a pass type, an optional visitor and a quantity. In one database transaction the system locks the row, **decreases `stock_quantity`**, saves the sale and issues the pass. **A quantity above the stock left is rejected with a clear message**, and nothing is saved.
- **Sales History:** pass type, visitor (or walk-in), staff member, quantity, total price and date, with filters and totals.

**BantayPass security features (from the capstone proposal)**

- **Signed single-use QR passes (M1/M3):** Ed25519 signatures through PHP `sodium` (RFC 8032). The pass holds no name and no unit. The checkpoint rejects forged, altered, replayed, expired and revoked passes.
- **Checkpoint (M3/M5):** scan with a camera or a USB scanner, check in after an ID sighting (the ID is never kept), check out, and see who is on site now.
- **Opt-in, one-to-one face check (M4):** for consenting adult recurring visitors only. It runs in the browser (face-api.js) with a blink liveness check. Only an encrypted 128-number template is stored, never a photo, and the live face is compared with that one template only, never searched against everyone.
- **Tamper-evident audit log (Accounting):** an HMAC-SHA256 hash chain over every sign-in, sale, check and change. An integrity check finds the exact row that was edited or deleted, and a signed checkpoint can be downloaded to keep off the server.
- **Role-based access (Authorization):** admins (property managers) manage pass types, staff and the audit log. Guards sell, verify and register visitors, and see visitor contacts masked.
- **Hardening:** CSRF on every form, Content-Security-Policy and other security headers, rate limits on sign-in, verification and face endpoints, and an encrypted session cookie.

## Tech stack

Laravel 12/13 · PHP 8.2+ (`gd`, `sodium`, `pdo_mysql`) · MySQL (XAMPP) or SQLite · Blade + Tailwind CSS 4 (Vite) · `qrcode`, `jsqr`, `@vladmandic/face-api` · PHPUnit

## Database schema

The four IT0049 tables keep the required columns and foreign keys. The changes are INT ids, DATETIME columns, `role` on users, `validity_hours` and `deleted_at` (archive) on products, and `unit_price` (a price snapshot) on sales.

```mermaid
erDiagram
    users ||--o{ sales : "sold_by"
    products ||--o{ sales : "product_id"
    customers |o--o{ sales : "customer_id (nullable)"
    sales ||--|| passes : "issues"
    customers ||--o| face_templates : "opt-in"
    users ||--o{ audit_logs : "actor"

    products { int id PK  varchar name  decimal price  int stock_quantity  varchar image  datetime created_at }
    customers { int id PK  varchar full_name  varchar email  varchar phone  datetime created_at }
    users { int id PK  varchar username UK  varchar full_name  varchar password  varchar avatar  varchar role  datetime created_at }
    sales { int id PK  int product_id FK  int customer_id FK  int sold_by FK  int quantity  decimal total_price  datetime created_at }
    passes { int id PK  int sale_id FK  char pass_code UK  varchar signature  varchar status }
    face_templates { int id PK  int customer_id FK  text descriptor "encrypted" }
    audit_logs { bigint id PK  varchar action  char prev_hash  char hash }
```

- Migrations: `database/migrations`
- Seeder: `database/seeders/DatabaseSeeder.php` (replays a week of sales through the real sale service)
- MySQL export: `database/bantaypass.sql`

## Setup (Windows + XAMPP)

**Fastest way:** start **MySQL** in the XAMPP Control Panel, then double-click **`setup.bat`** in the project folder. It checks PHP (and offers to enable missing extensions in `php.ini`, with a backup), runs `composer install`, creates `.env` and the `bantaypass` database, links storage, migrates, seeds the demo data, and opens http://127.0.0.1:8000. Next time, double-click **`start.bat`**.

**Manual steps:**


**Requirements:** XAMPP with PHP 8.2 or newer (PHP 8.3+ installs Laravel 13; PHP 8.2 installs Laravel 12) and [Composer](https://getcomposer.org). Node.js is optional, because the built CSS/JS and face models are already in `public/`.

1. In `php.ini` (XAMPP → Apache → Config → PHP), make sure these lines are **not** commented: `extension=gd`, `extension=sodium`, `extension=zip`, `extension=pdo_mysql` (and `extension=pdo_sqlite` to run the tests).
2. Start **MySQL** in the XAMPP Control Panel. In phpMyAdmin, create a database named `bantaypass` (or import `database/bantaypass.sql`).
3. In a terminal inside the project folder, run:

`composer install` creates `composer.lock` for your PHP version; commit it with the project.

```bash
composer install
copy .env.example .env          # macOS/Linux: cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed      # skip "migrate" if you imported bantaypass.sql: php artisan db:seed
php artisan serve
```

4. Open **http://127.0.0.1:8000**.

**No MySQL?** In `.env`, set `DB_CONNECTION=sqlite`, comment out the other `DB_` lines, and run `php artisan migrate --seed` (it creates `database/database.sqlite`).

**Changing the front end?** Run `npm install`, then `npm run build` (or `npm run dev` while you edit).

### Demo accounts

| Role | Username | Password |
|---|---|---|
| Property Manager (Admin) | `admin` | `BantayAdmin2026` |
| Security Guard | `guard` | `BantayGuard2026` |
| Security Guard (no sales, deletable) | `ana.delacruz` | `BantayGuard2026` |

Demo data: 8 pass types (one low on stock, one out of stock), 10 fictional visitors, and 22 sales over the past week.

### Quick demo of the required workflow

1. Sign in as `admin` → **Record Sale** → *Pool Guest Pass*, visitor *Grace Tan*, quantity 2 → the stock drops by 2 and a signed QR pass appears.
2. **Record Sale** → *Event Hall Guest Pass* (2 slots left), quantity 3 → the sale is rejected: *"Not enough stock: only 2 slots … but 3 were requested."*
3. **Sales History** lists both the new sale and the earlier ones.
4. **Checkpoint** → paste the pass code from the receipt → **Valid pass** → tick *ID sighted* → **Check in**. Paste it again and it is rejected as **Already used**.

## Tests

```bash
php artisan test
```

59 feature tests (256 assertions) cover: guest redirects on every page, sign-in and lockout, role checks, product/visitor/staff CRUD, image upload rules (non-image, too small, too big), bcrypt password hashing, stock decrease, over-stock rejection, exact-stock edge case, sales history, pass signature/replay/expiry/revocation, face consent and one-to-one matching, and audit-chain tamper detection.

Command-line checks: `php artisan bantaypass:verify-log` (audit chain) and `php artisan bantaypass:keys` (key fingerprints; add `--force` to rotate the keys).

## Deployment (hosted link)

Any PHP 8.2+ host with MySQL works (for example Railway, Render with Docker, or a VPS).

1. Push this repository to GitHub (see below).
2. On the host, set these environment variables from `.env.example`: `APP_KEY` (from `php artisan key:generate --show`), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, the `DB_*` values, and `SESSION_SECURE_COOKIE=true`.
3. Build/start commands: `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force --seed`, `php artisan storage:link`, `php artisan config:cache`, then serve `public/`.
4. Use **HTTPS**. Browsers allow the camera (QR scan, face check) only on HTTPS or on `localhost`.

### Deploy on Railway (Docker)

The repository includes a `Dockerfile` and `docker/start.sh` (migrates, seeds once, and serves).

1. In Railway, create a project from the GitHub repo and add a **MySQL** service.
2. On the app service, set these variables: `APP_URL=https://<your-domain>.up.railway.app`, `DB_CONNECTION=mysql`, `DB_URL=${{MySQL.MYSQL_URL}}`, `SESSION_SECURE_COOKIE=true`.
3. Add a volume mounted at `/app/storage`, so uploaded images, signing keys, and the auto-generated `APP_KEY` survive redeploys. (If `APP_KEY` is not set, `docker/start.sh` creates one on the volume.)
4. Generate a public domain. The app answers on HTTPS, so the camera features work.

### Push to GitHub

```bash
git init
git add .
git commit -m "BantayPass Pass Desk - IT0049 midterm"
git branch -M main
git remote add origin https://github.com/<your-account>/bantaypass.git
git push -u origin main
```

`.env`, `vendor/`, `node_modules/`, the SQLite file and the signing keys are excluded by `.gitignore`.

## Project structure

```
app/Http/Controllers   Auth/Login, Dashboard, Product, Customer, User, Sale, Checkpoint, Face, AuditLog
app/Http/Requests      Form Request validation for every form
app/Http/Middleware    SecurityHeaders (CSP, frame, sniffing, camera policy)
app/Models             User, Product, Customer, Sale, Pass, FaceTemplate, AuditLog
app/Services           SaleService (transaction), PassSigner/PassVerifier (Ed25519),
                       AuditLogger (hash chain), ImagePreparer (GD), FaceMatcher, KeyStore
resources/views        Blade views + components (layout, fields, badges, pagination)
resources/js/pages     sale-create, qr-render, qr-scan, face (blink liveness)
routes/web.php         auth group + admin (can:admin) group
tests/Feature          59 feature tests
```

## Team

| Name | Role |
|---|---|
| Kyle Pingol | Project Lead · Back-end Developer (Laravel, database, security) |
| Chiara Rane Jordar | Front-end Developer · QA & Documentation |

## Notes and limits

- The blink check stops printed photos. It is not tested against video replays or masks, and the guard always makes the final decision.
- Face templates are encrypted with the app key but are not irreversible templates (ISO/IEC 24745), as stated in the proposal.
- Demo people are fictional. Real use needs the property DPO's approval and a Privacy Impact Assessment (RA 10173).

MIT License.
