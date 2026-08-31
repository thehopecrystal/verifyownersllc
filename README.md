# VerifyOwners

**Africa's Trusted Asset & Ownership Verification Network**

> Designed and built by **The Hope Crystal**

VerifyOwners is a full-stack multi-asset registration, verification, and ownership transfer platform built for Nigeria and the broader African market. It enables individuals, businesses, and government agencies to register, verify, and transfer ownership of land, vehicles, electronics, buildings, and other valuable assets — with tamper-proof digital certificates, fraud detection, and a complete audit trail.

---

## Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Default Credentials](#default-credentials)
- [Architecture](#architecture)
- [API](#api)
- [Security](#security)
- [Roadmap](#roadmap)
- [License](#license)

---

## Features

### User Features
- **Multi-asset registration** — Land, buildings, vehicles (plate/VIN/engine), electronics (IMEI/serial), commercial equipment, agricultural and corporate assets
- **KYC verification** — Upload NIN, BVN, passport, driver's licence, voter's card; tracked per document with admin review
- **Verification workflow** — 5-stage pipeline: Document Submission → Document Review → Field Inspection → Government Verification → Final Approval
- **Ownership transfer** — Secure multi-step flow with new owner email confirmation (HMAC token, 72h expiry) and admin approval
- **Digital certificates** — QR-coded, HMAC-signed certificates; public verification at `/verify/{number}`
- **Certificate search** — Search other users' verified assets and purchase certificate access for a configurable fee
- **Stolen asset reporting** — Report assets stolen or recovered; platform-wide visibility with rate limiting (3 reports/hr)
- **Wallet** — Top-up via Paystack; used for services and certificate access fees
- **Escrow payments** — Buyer-funded escrow for asset sales; atomic wallet credit on admin-released transfer
- **Referral system** — Unique 14-char HMAC-derived codes; self-referral blocked; dashboard to track conversions
- **Two-factor authentication** — Google Authenticator TOTP via pragmarx/google2fa; 15-minute setup window; session migration after enable
- **In-app notifications** — Real-time notification centre with unread badge counter
- **Dark / light mode** — System preference detected on first visit; saved to localStorage; zero flash on page load

### Admin Features
- **Verification dashboard** — Filter by asset category, verification stage, status, assignee, and date range
- **One-click approve/reject** — Auto-generates stable, non-predictable HMAC certificate number on approval
- **Transfer approvals** — Review, approve, or reject with escrow release on completion
- **KYC management** — Approve, reject, or reset individual documents; override user's overall KYC status
- **User management** — Activate/suspend accounts, update roles, approve KYC
- **Fraud alerts** — Duplicate document detection creates severity-ranked alerts
- **Inspection scheduling** — Assign inspectors, schedule field visits, collect reports
- **Bulk CSV export** — Users, assets, verifications with date and filter ranges
- **Audit trail** — Every admin action logged with IP address, user agent, and model state

### Super Admin Features
- **Platform settings** — App name, logo, favicon, support contacts, maintenance mode
- **Payment gateways** — Paystack / Flutterwave / Stripe — toggle on/off + enter API keys from settings UI
- **Social login** — Google / Facebook OAuth — toggle on/off + enter client credentials from settings UI
- **SMTP settings** — Configure outbound email from the admin panel without touching server files
- **Pricing plans** — Edit names, prices, asset limits, transfer limits, feature lists
- **Notification broadcast** — Send to all active users, users by role, or a specific user by email
- **Certificate search fee** — Set the fee charged when a user looks up another user's certificate

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend | Laravel 12 (PHP 8.2) |
| Database | MySQL 8+ |
| Frontend | Blade + Tailwind CSS v4 |
| Charts | Chart.js 4 (CDN, no npm) |
| Build tool | Vite 7 |
| 2FA | pragmarx/google2fa-laravel |
| API auth | laravel/sanctum |
| Payments | Paystack (HMAC webhook + redirect flow) |
| Queue | Database driver |
| Cache | Database driver |
| Storage | Local disk (configurable per-disk to S3) |

---

## Requirements

- PHP 8.2 or higher with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
- MySQL 8.0+ or MariaDB 10.6+
- Composer 2.x
- Node.js 18+ and npm 9+
- XAMPP, Laragon, or native LAMP/LEMP stack

---

## Installation

### 1. Clone and install dependencies

```bash
git clone https://github.com/your-org/verifyowners.git
cd verifyowners
composer install
npm install && npm run build
```

### 2. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and set at minimum:

```env
APP_NAME="VerifyOwners"
APP_URL=http://localhost/verifyowners/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=verifyowners
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Create the database

```sql
CREATE DATABASE verifyowners CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Run migrations and seed

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

### 5. Start the server

```bash
php artisan serve
# Then open http://127.0.0.1:8000
```

Or via XAMPP: `http://localhost/verifyowners/public`

---

## Configuration

### Payment Gateways

API keys are entered from the admin panel — **Super Admin → Settings → Payment Gateways**. No `.env` changes needed.

| Gateway | Region | Notes |
|---------|--------|-------|
| Paystack | Nigeria / Africa | Recommended; webhook HMAC-SHA512 verified |
| Flutterwave | Pan-Africa | Toggle + keys from settings |
| Stripe | International | Toggle + keys from settings |

### Social Login

Enable and configure from **Super Admin → Settings → Social Login**. The OAuth callback URL to register is:

```
https://verifyowners.com/auth/{provider}/callback
```

### Email / SMTP

Configure from **Super Admin → Settings → Email / SMTP**, or via `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@verifyowners.com
MAIL_FROM_NAME="VerifyOwners"
```

### Queue Worker (production)

```bash
php artisan queue:work --tries=3 --timeout=60
```

Use Supervisor to keep the worker alive. Notifications, exports, and async operations are queued.

### Scheduler (production)

```bash
# Add to crontab (crontab -e)
* * * * * cd /path/to/verifyowners && php artisan schedule:run >> /dev/null 2>&1
```

---

## Default Credentials

Three accounts are created by the seeder:

| Role | Email | Password |
|------|-------|----------|
| **Super Admin** | `admin@verifyowners.com` | `Admin@123456` |
| **Verifier (Admin)** | `verifier@verifyowners.com` | `Admin@123456` |
| **Test User** | `user@verifyowners.com` | `User@123456` |

> **Change all passwords immediately after first login on any non-local environment.**

---

## Architecture

### Project structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/           # 11 admin-only controllers
│   │   ├── Api/             # JWT API (auth + assets)
│   │   └── Auth/            # Login, register, 2FA, password reset
│   └── Middleware/          # Admin, SuperAdmin, TwoFactor, ActiveUser
├── Models/                  # 35 Eloquent models
└── Notifications/           # 6 notification classes (database channel)

database/
├── migrations/              # 29 migrations
└── seeders/                 # Roles, admin users, subscription plans, settings

resources/views/
├── layouts/                 # app.blade.php · admin.blade.php · auth.blade.php
├── admin/                   # Dashboard, verifications, transfers, KYC, users, settings
├── assets/                  # Registration wizard + detail page
├── transfers/               # 6-step transfer tracker
├── certificates/            # Public verify portal + paid access flow
├── kyc/                     # Document upload page
└── pages/ · legal/          # Marketing and legal pages

routes/
├── web.php                  # ~145 named web routes
└── api.php                  # JWT-protected REST API (v1)
```

### Verification pipeline

```
Draft → Pending (submitted)
     → Document Review (admin assigned)
     → Field Inspection (inspector scheduled)
     → Government Verification
     → Approved → HMAC Certificate Issued
     OR Rejected (at any stage, with reason)
```

### Transfer pipeline

```
Initiated by current owner
  → Pending Confirmation (email sent to new owner)
    → New Owner Confirms (HMAC link, 72h TTL, single-use)
      → Under Review (admin notified)
        → Approved → Ownership transferred, history logged
        OR Rejected → Transfer closed with reason
```

---

## API

The REST API is secured with JWT bearer tokens (tymon/jwt-auth). Generate the signing secret with `php artisan jwt:secret`.

**Base URL:** `/api/v1`

### Authentication

```http
POST /api/auth/login
Content-Type: application/json

{"email": "user@verifyowners.com", "password": "secret"}
```

```json
{"token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...", "user": {"id": 1, "name": "John", ...}}
```

### Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| `POST` | `/api/v1/auth/login` | No | Issue JWT token |
| `POST` | `/api/v1/auth/logout` | Bearer | Revoke token |
| `GET` | `/api/v1/auth/me` | Bearer | Authenticated user |
| `GET` | `/api/v1/assets` | Bearer | List own assets |
| `GET` | `/api/v1/assets/{asset_number}` | Bearer | Asset detail |
| `GET` | `/api/v1/assets/verify/{number}` | No | Public asset lookup |
| `GET` | `/api/v1/verify/{cert_number}` | No · 30/min | Certificate verification |

---

## Security

| Concern | Implementation |
|---------|---------------|
| **Mass assignment** | Privileged fields (`role`, `kyc_status`, `wallet_balance`, `is_active`) in `$guarded`; never mass-assignable via forms |
| **Privilege escalation** | Only super admins can assign `super_admin` role; self-role-change blocked |
| **CSRF** | All state-changing web routes protected; Paystack webhook exempted and HMAC-verified instead |
| **2FA session fixation** | `session()->migrate(true)` called after 2FA enable and after each verify step |
| **Wallet race condition** | `lockForUpdate()` + `increment()` inside `DB::transaction()` in all wallet operations |
| **Certificate numbers** | `HMAC-SHA256(asset_number:id, APP_KEY)` — deterministic for same asset, unguessable without key |
| **Transfer tokens** | `hash_hmac('sha256', Str::random(40), APP_KEY)` + 72-hour expiry + single-use (nulled on confirm) |
| **Open redirect** | Paystack `authorization_url` validated against `checkout.paystack.co` regex before redirect |
| **Paystack webhook** | HMAC-SHA512 signature verified before any DB writes |
| **Escrow disputes** | Release blocked if `transfer.status === 'disputed'`; re-checked inside lock |
| **KYC approval** | Requires at least one approved primary ID (NIN / BVN / Passport / Driver's licence / Voter's card) |
| **XSS in notifications** | `strip_tags()` applied to admin broadcast title and message before storage |
| **Rate limiting** | Login 10/min · Register 5/min · Password reset 5/min · Stolen reports 3/hr · Transfer confirm 10/hr · Cert search 30/min · API 60/min |
| **2FA on financial ops** | Wallet top-up, transfer initiation, escrow funding, certificate purchase behind `two_factor` middleware |
| **Document storage** | Files outside webroot in `storage/app/`; served via authenticated download endpoint |
| **Duplicate document detection** | SHA-256 hash checked on upload; `FraudAlert` (severity: high) created on match |
| **Referral self-abuse** | Self-referral blocked (`email != referrer.email`); 14-char HMAC-derived codes |

### Access levels

| Role | What they can do |
|------|-----------------|
| `super_admin` | Everything — including platform settings, gateway keys, pricing, SMTP, notification broadcast |
| `admin` | Verifications, transfers, KYC, users, inspections, exports, audit trail |
| `user` | Own assets, transfers, KYC upload, wallet, certificate lookup |

Custom roles can be created with any combination of 9 permissions:
`view_assets` · `manage_assets` · `verify_assets` · `view_users` · `manage_users` · `view_transfers` · `approve_transfers` · `view_reports` · `manage_settings`

---

## Testing & CI

```bash
composer test            # config:clear + php artisan test (sqlite :memory:)
vendor/bin/pint --test  # code style (Laravel Pint)
composer audit          # dependency security advisories
```

25 feature tests cover the payment/webhook, wallet, escrow, JWT auth and transfer-token paths. GitHub Actions (`.github/workflows/ci.yml`) runs Pint + the full suite on every push and PR to `main`.

---

## Roadmap

- [ ] Server-side PDF certificate generation
- [ ] WhatsApp / SMS notification integration (Termii / Twilio)
- [ ] Flutter mobile app using the JWT API
- [ ] Multi-language support — Yoruba, Hausa, Igbo
- [ ] Blockchain anchoring for certificate immutability
- [ ] Government agency API integration (NIMC, FRSC, CAC)

---

## Author

**The Hope Crystal**
Creator and lead developer of VerifyOwners.

---

## License

Proprietary — All rights reserved.
© 2026 VerifyOwners · Designed & built by **The Hope Crystal** · Made for Africa 🌍
