# PESO Bay Laguna — Web Admin (Laravel)

Laravel 12 web application and REST API for the PESO Bay Laguna SPES system. It is the single source of truth for the whole project: database, authentication, business rules, reporting, and the API consumed by the GoScan mobile app.

---

## Requirements

- PHP 8.2+ with extensions: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` or `imagick`
- Composer 2.x
- Node.js 18+ and npm
- MySQL / MariaDB (XAMPP works)

---

## Setup

```powershell
cd peso-bay-laguna-website

composer install                  # PHP dependencies
npm install                       # JS dependencies

Copy-Item .env.example .env       # create environment file
php artisan key:generate          # generate APP_KEY

# Create the database first, then:
php artisan migrate               # build the schema

npm run build                     # compile frontend assets
composer run dev                  # serve + queue worker + Vite
```

The app runs at `APP_URL` from your `.env`.

> **Important:** `composer run dev` binds to a fixed LAN IP so the mobile app can reach the API. If your network changes, edit the IP inside the `dev` script in [composer.json](composer.json), and keep `APP_URL` / `FLASK_BACKEND_URL` in `.env` in sync.

---

## Modules

### Admin

| Module | Purpose |
|---|---|
| Dashboard | Statistics, notifications, quick actions |
| SPES Batch | Create batches, set application/orientation dates, close applications, end batch |
| Application Management | Applicant pipeline: requirements → interview → exam → contract; convert to SPES |
| Renewal Management | Existing scholars renewing for the next batch |
| SPES Management | Availments 1–4, bulk complete, scholar details |
| Deployment | Assign scholars to host organizations |
| Attendance Tracking | Daily time records (DTR) feeding payroll |
| Payroll | Periods, generation, status, releases |
| Documents & Schools | Bulk verify/reject documents, Letter of Verification alerts |
| Announcement Management | Publish announcements to website and mobile app |
| Messages | Direct and group chat with scholars |
| Reports & Analytics | Charts, trends, employment history, exports |
| Account Management | Archive/unarchive users |
| Activity Logs | Audit trail of system actions |
| Login Activity | Login attempts, IP addresses |
| Logbook | Office visitor records |
| Settings | Profile, email, password, profile picture |

### API (consumed by `goscan_app`)

| Controller | Responsibility |
|---|---|
| `Api/AuthController` | Login, registration, verification, password reset |
| `Api/ScholarController` | Scholar dashboard data |
| `Api/GoScanController` | Document upload / scan intake |
| `Api/DocumentController` | Document retrieval and templates |
| `Api/ChatController` | Conversations and messages |
| `Api/ProfileController` | Profile updates |

Role checks are enforced by [app/Http/Middleware/CheckRole.php](app/Http/Middleware/CheckRole.php).

---

## Project Structure

```
app/
├── Exports/         # ApplicantsExport, ScholarsExport, SpesExport
├── Imports/         # ApplicantsImport, ScholarsImport, SpesImport
├── Http/
│   ├── Controllers/Admin/    # admin module controllers
│   ├── Controllers/Api/      # mobile API controllers
│   └── Middleware/           # CheckRole, HandleInertiaRequests
├── Mail/            # CustomEmail
└── Models/
    ├── Applicant/   # new applicant, renewal, requirements
    ├── General/     # admin info, announcements, notifications, documents
    ├── Logs/        # activity logs, login activity, logbook
    └── Spes/        # core, availment, deployment/payroll/DTR, education, personal
database/migrations/            # full schema
resources/                      # Blade / Inertia views
routes/web.php, routes/api.php   # route definitions
```

---

## Database

- **Name:** `peso_bay_laguna_project_db`
- **Engine:** MySQL / MariaDB

```powershell
php artisan migrate            # fresh schema
# or restore the project dump:
mysql -u root peso_bay_laguna_project_db < ..\peso_bay_laguna_project_db.sql
```

---

## Related Components

- [`../goscan_app`](../goscan_app) — Flutter mobile client
- [`../backend`](../backend) — Flask AI backend called for OCR, NLP, and DOCX→PDF

---

## Troubleshooting

| Problem | Fix |
|---|---|
| `Class "..." not found` | `composer dump-autoload` then `php artisan config:clear` |
| Blank page after config change | `php artisan config:clear; php artisan cache:clear` |
| Upload fails / 413 error | Raise `upload_max_filesize` and `post_max_size` in `php.ini` |
| Emails not sending | Verify SMTP credentials in `.env` (`MAIL_*`) |
| Route not found | `php artisan route:clear` |
