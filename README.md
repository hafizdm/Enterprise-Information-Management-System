# EIMS — Employee Information Management System

Internal web application for **PT Rapid Infrastruktur Indonesia (RII)** that covers employee data, HR workflows (leave, business trips/SPD), and an end-to-end **Travel Booking** module from travel request through vendor quotation, booking, ticket issuance, RFP and vendor payment reporting.

Built with Laravel 13, Blade, Tailwind CSS 4 and Vite.

---

## Modules

| Area | What it does | Main code |
|---|---|---|
| **Auth & Users** | Username/password login, forced password change on first login, user management, roles & permissions (Spatie) | `AuthController`, `Admin/UserController`, `RolePermissionSeeder` |
| **Master Data** | Divisions, positions, projects (cost center, approvers), cost levels | `Master/*` |
| **Employees** | Employee records, digital business card with public QR link (`/c/{token}`), vCard and PDF export | `HR/EmployeeController`, `HR/EmployeeBusinessCardController`, `Public/PublicBusinessCardController` |
| **Leave** | Leave requests, manager approval (including approve-from-email), HR monitoring, PDF | `HR/LeaveRequestController`, `LeaveApprovalSettingController` |
| **SPD (business trips)** | SPD submission and approval, SPD reports with manager approval, PDFs | `HR/Spd*Controller` |
| **Travel Booking** | Travel requests (from SPD or project) → vendor inquiry by email → quotation review → site selection → booking → ticket/voucher → travel orders | `Travel/*`, `Services/Travel/*` |
| **Travel Finance** | RFP (request for payment), finance RFP processing, vendor credit limits, payment and outstanding reports (Excel/PDF) | `Travel/TravelRfpController`, `Travel/TravelFinanceRfpController`, `Travel/Vendor*Report*Controller` |
| **Notifications & Admin** | Configurable notification settings, delivery logs, system activity log (System Administrator only) | `Admin/*`, `Notification/*`, `Services/Notification/*` |

Vendors have **no login**. All vendor communication goes through email (Microsoft Graph), and EIMS links incoming replies back to the correct inquiry.

### Roles

Seeded by `database/seeders/RolePermissionSeeder.php`:

`System Administrator`, `Employee`, `Employee Approval`, `Finance`, `HRD` (acts as HR/GA Head Office), `Document Control`, `Board of Director`, `HR/GA Site`, `GA HO`.

Permissions use dot notation (`spd.approve`, `travel.inquiry`, `travel.rfp-mark-paid`, …). Policies live in `app/Policies/Travel`.

---

## Tech stack

- PHP **8.3+**, Laravel **13**
- `spatie/laravel-permission`: roles & permissions
- `barryvdh/laravel-dompdf`: PDF generation (leave, SPD, business cards, reports)
- `endroid/qr-code`: business card QR codes
- `symfony/microsoft-graph-mailer` + `symfony/http-client`: outbound mail and inbound mailbox polling via Microsoft Graph
- Tailwind CSS 4 + Vite 8 for the frontend
- PHPUnit 12 for tests

---

## Getting started

### Requirements

- PHP 8.3+ with the usual Laravel extensions (`mbstring`, `openssl`, `pdo`, `gd`, `zip`, …)
- Composer 2
- Node.js 20+ and npm
- SQLite (default) or MySQL/MariaDB

### Install

```bash
git clone <repo-url> eims
cd eims
composer setup
```

`composer setup` installs PHP dependencies, copies `.env.example` to `.env`, generates `APP_KEY`, runs migrations, and builds frontend assets.

Then seed roles and permissions and link public storage (needed for employee photos and business cards):

```bash
php artisan db:seed
php artisan storage:link
```

### Create the first admin user

The seeder creates roles and permissions only, **not users**. Create an admin from Tinker:

```bash
php artisan tinker
```

```php
$u = App\Models\User::create([
    'username' => 'admin',
    'email' => 'admin@example.com',
    'password' => 'change-me',      // hashed by the model cast
    'is_active' => true,
    'must_change_password' => true,
]);
$u->assignRole('System Administrator');
```

Log in at `/login` with the **username**. You will be asked to change the password.

### Run locally

```bash
composer dev
```

This starts the app server, queue worker, log tail and Vite together. The app runs at `http://localhost:8000`.

---

## Configuration

Most defaults in `.env.example` work for local development. Mail is logged (`MAIL_MAILER=log`) unless you configure Microsoft Graph.

### Database

SQLite is the default (`database/database.sqlite`). For MySQL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eims
DB_USERNAME=root
DB_PASSWORD=
```

### Microsoft Graph mail

Needed for real email delivery and for the Travel module's vendor inbox polling. It uses an Azure AD app registration with application permissions to send and read mail for the mailboxes below.

```dotenv
MAIL_MAILER=graph

MAIL_TENANT_ID=
MAIL_CLIENT_ID=
MAIL_CLIENT_SECRET=

# Mailbox used to email vendors and receive their replies
MAIL_VENDOR_ADDRESS=
MAIL_VENDOR_NAME="HR/GA Head Office - PT Rapid Infrastruktur Indonesia"

# Mailbox used for internal system notifications
MAIL_NOTIFICATION_ADDRESS=
MAIL_NOTIFICATION_NAME="EIMS Notification"
```

These keys are read in `config/services.php` (`microsoft_graph`, `travel`, `notification`) and `config/mail.php` (`graph` mailer). The transport is registered in `app/Providers/AppServiceProvider.php`.

### Queue

`QUEUE_CONNECTION=database`. Notifications are queued, so a worker must be running (`composer dev` starts one; in production use `php artisan queue:work` under a process manager).

### Scheduler

Defined in `routes/console.php`:

| Command | Schedule | Purpose |
|---|---|---|
| `travel:poll-inbound` | every 5 min | Pull vendor email replies from the Graph mailbox into inquiries |
| `travel:dispatch-vendor-outstanding-reports` | every minute | Send vendor outstanding reports when due (Asia/Jakarta schedules) |
| `travel:dispatch-rfp-due-date-reminders` | daily 08:00 WIB | Daily digest of RFPs approaching their due date |

Run the scheduler locally with `php artisan schedule:work`. In production, add the standard cron entry:

```cron
* * * * * cd /path/to/eims && php artisan schedule:run >> /dev/null 2>&1
```

Maintenance command: `php artisan travel:reconcile-spd-requests --dry-run` creates missing travel requests for approved SPDs. Run it without `--dry-run` to apply.

---

## Testing

```bash
composer test
# or a subset
php artisan test --filter=Travel
```

Tests live in `tests/Feature` (Admin, BusinessCard, Notification, Travel) and `tests/Unit`. Graph mail is stubbed in the `testing` environment when no client secret is set.

Code style:

```bash
./vendor/bin/pint
```

---

## Project layout

```
app/
  Console/Commands/Travel/   scheduled & maintenance commands
  Http/Controllers/          Admin, HR, Master, Travel, Notification, Public
  Models/                    Eloquent models (Travel/* for the booking module)
  Notifications/             mail notifications (leave, SPD, travel)
  Policies/Travel/           authorization for travel resources
  Services/                  business logic (Travel, Notification, BusinessCard)
database/
  migrations/                schema history
  seeders/                   roles & permissions
resources/views/             Blade templates
routes/web.php               all HTTP routes
routes/console.php           scheduler
```

---

## Documentation

Design and requirement documents are kept in the repository root and `doc/` / `docs/` (mostly in Bahasa Indonesia):

- `PRD.md`: Travel Booking product requirements
- `EIMS_TECHNICAL_BLUEPRINT_P0.3.md`: technical blueprint
- `EIMS_DATABASE_DESIGN_P0.3.md`: database design
- `EIMS_AUTHENTICATION_AUTHORIZATION_DESIGN_P0.3.md`: auth & permission model
- `EIMS_REGRESSION_TEST_PLAN_P0.3.md`: regression test plan
- `doc/travel-booking/`, `docs/travel-booking/`: per-phase design notes and investigation reports

---

## License

Proprietary. Internal use by PT Rapid Infrastruktur Indonesia.
