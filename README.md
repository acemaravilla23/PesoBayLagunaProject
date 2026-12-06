# PESO Bay Laguna Project

An integrated employment information system for the **Public Employment Service Office (PESO) of Bay, Laguna**, built around the **Special Program for Employment of Students (SPES)**.

The project is a monorepo made up of three cooperating applications.

---

## Table of Contents

- [Architecture](#architecture)
- [Repository Structure](#repository-structure)
- [Tech Stack](#tech-stack)
- [Prerequisites](#prerequisites)
- [Setup: Laravel Web Admin](#1-laravel-web-admin-peso-bay-laguna-website)
- [Setup: Flask AI Backend](#2-flask-ai-backend-backend)
- [Setup: Flutter Mobile App](#3-flutter-mobile-app-goscan_app)
- [AI Model & Dataset Resources](#ai-model--dataset-resources)
- [Database](#database)
- [Running the Whole System](#running-the-whole-system)
- [Troubleshooting](#troubleshooting)

---

## Architecture

```
   ┌───────────────────────┐        ┌──────────────────────────┐
   │  GoScan Mobile App    │        │  Laravel Web Admin       │
   │  (Flutter)            │        │  (PESO staff / admin)    │
   └───────────┬───────────┘        └────────────┬─────────────┘
               │        REST / JSON API         │
               └───────────────┬────────────────┘
                               ▼
                  ┌────────────────────────┐
                  │  Laravel Application   │
                  │  + MySQL Database      │
                  └───────────┬────────────┘
                              │ HTTP (OCR / NLP / DOCX→PDF)
                              ▼
                  ┌────────────────────────┐
                  │  Flask AI Backend      │
                  │  OCR · NLP · YOLO      │
                  └────────────────────────┘
```

- The **Laravel app** is the single source of truth (database, auth, business rules).
- The **Flutter app** is a client that talks to the Laravel API.
- The **Flask backend** is an internal service called by Laravel for document intelligence: OCR text extraction, NLP entity extraction, DOCX→PDF rendering, and YOLO-based document authenticity detection (logo / stamp / dry seal).

---

## Repository Structure

```
peso_bay_laguna_project/
├── peso-bay-laguna-website/     # Laravel 12 web admin + REST API
│   ├── app/Http/Controllers/    # Admin + Api controllers
│   ├── app/Models/              # Eloquent models (Spes, Applicant, etc.)
│   ├── database/migrations/     # Full schema
│   ├── resources/               # Blade / Inertia views
│   └── routes/                  # web.php, api.php
│
├── goscan_app/                  # Flutter mobile app (applicants & scholars)
│   ├── lib/features/            # auth, chat, goscan, new_applicant, scholar
│   ├── lib/services/            # api_service, auth_service, goscan_service ...
│   └── assets/                  # images, documents, fonts
│
├── backend/                     # Flask AI backend
│   ├── app/blueprints/ocr/      # OCR endpoints
│   ├── app/blueprints/nlp/      # NLP endpoints
│   ├── app/blueprints/documents/# DOCX → PDF rendering
│   ├── app/blueprints/validation/ # Document validators
│   └── app/blueprints/detector/ # YOLO logo/stamp/seal detection
│
├── peso_bay_laguna_project_db.sql   # MySQL database dump
├── user_manual.html                 # 4-page user manual (web + mobile)
└── .gitignore
```

---

## Tech Stack

| Layer | Technology |
|---|---|
| Web admin / API | Laravel 12, PHP 8.2+, Inertia.js, Blade, MySQL |
| Mobile app | Flutter 3.7+ / Dart, HTTP, SharedPreferences, Image Picker |
| AI backend | Python 3.13, Flask, Ultralytics YOLOv8, Tesseract / EasyOCR, spaCy |
| Documents | PHPWord, DomPDF, TCPDF, Maatwebsite Excel, docxtpl, docx2pdf |
| Reporting | PhpSpreadsheet exports (applicants, scholars, SPES) |

---

## Prerequisites

Install these before you begin.

| Tool | Version | Needed for |
|---|---|---|
| XAMPP (Apache + MySQL/MariaDB) | 8.x | Laravel + database |
| PHP | 8.2+ | Laravel |
| Composer | 2.x | PHP dependencies |
| Node.js + npm | 18+ | Frontend assets (Vite) |
| Python | 3.13 (3.10+) | Flask backend |
| Flutter SDK | 3.7+ | Mobile app |
| Android Studio / SDK | latest | Building the APK |
| Tesseract OCR | 5.x | OCR text extraction |
| Microsoft Word **or** LibreOffice | — | DOCX → PDF conversion |
| Git | 2.x | Version control |

---

## 1. Laravel Web Admin (`peso-bay-laguna-website`)

```powershell
cd peso-bay-laguna-website

# 1. Install PHP dependencies
composer install

# 2. Install JS dependencies
npm install

# 3. Create your environment file
Copy-Item .env.example .env

# 4. Generate the application key
php artisan key:generate

# 5. Create the database (see the Database section), then migrate
php artisan migrate

# 6. Build frontend assets
npm run build

# 7. Start the server (and queue worker + Vite in dev)
composer run dev
```

The app is then available at the URL in your `.env` (`APP_URL`).

> **Note:** `composer run dev` binds to a specific LAN IP so that the mobile app can reach it. Edit the IP in the `dev` script inside `composer.json` if your network changes.

---

## 2. Flask AI Backend (`backend`)

```powershell
cd backend

# 1. Create and activate a virtual environment
python -m venv .venv
.\.venv\Scripts\Activate.ps1

# 2. Install Python dependencies
pip install -r requirements.txt

# 3. Download the required language model
python -m spacy download en_core_web_sm

# 4. Configure environment
Copy-Item .env.example .env
#    -> edit NETWORK_HOST, OCR_TESSERACT_PATH and TEMPLATES_DIR for your machine

# 5. Run
python wsgi.py
```

Server defaults to `http://0.0.0.0:5000`.

### Main endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| `GET` | `/health/` | Health check |
| `POST` | `/api/ocr/scan` | OCR an uploaded image (`file`, optional `lang`) |
| `POST` | `/api/nlp/extract` | Extract entities/keywords from text |
| `POST` | `/api/documents/render-pdf` | Render a DOCX template into a PDF |
| `POST` | detector routes | Verify logo / stamp / dry seal in a document |

Quick test:

```powershell
curl -X POST -F "file=@C:/path/to/image.jpg" http://localhost:5000/api/ocr/scan
```

---

## 3. Flutter Mobile App (`goscan_app`)

```powershell
cd goscan_app

# 1. Fetch Dart packages
flutter pub get

# 2. Point the app at your Laravel server
#    Edit: lib/config/api_config.dart  and  lib/config/network_config.dart
#    Set the base URL to http://<YOUR-LAN-IP>:8000/api

# 3. Run on a connected device or emulator
flutter run

# 4. Build a release APK
flutter build apk --release
```

> The device and the Laravel server must be on the same network. Use your machine's LAN IP (not `localhost`) so the phone can connect.

---

## AI Model & Dataset Resources

The trained YOLO detection weights are **already included** in the repository:

```
backend/app/blueprints/detector/models/detector_best.pt         (~21.5 MB)
backend/app/blueprints/detector/models/detector_best_tuned.pt   (~21.5 MB)
```

### Excluded from Git (download or regenerate these)

| Resource | Size | Why excluded | How to obtain |
|---|---|---|---|
| `detector/datasets/` | ~1 GB | 1334 images up to 37 MB each; exceeds GitHub limits | Download from the project's dataset archive (contact the project owner) and extract to `backend/app/blueprints/detector/datasets/` |
| `detector/runs/` | ~130 MB | Training checkpoints / TensorBoard output artifacts | Regenerate by training: `python train.py` (or `tuning_train.py`) |
| `yolov8s.pt` | 21.5 MB | Base pretrained weights, auto-downloaded by Ultralytics | Downloaded automatically on first run, or from [Ultralytics releases](https://github.com/ultralytics/assets/releases) |
| `detector/test_datasets/` | small | Sample test images | Optional — re-add your own samples |

### To use the detector as-is

No extra download is needed — the committed weights are enough for inference:

```powershell
cd backend/app/blueprints/detector
python infer.py
```

### To retrain the model

1. Restore `datasets/` (see the table above).
2. Verify `data.yaml` points to the correct dataset paths.
3. Run training:

```powershell
python train.py            # baseline training
python tuning_train.py     # hyperparameter-tuned training
```

Outputs land in `runs/detect/`, which is git-ignored.

### Other external downloads

| Resource | Install |
|---|---|
| Tesseract OCR (Windows) | https://github.com/UB-Mannheim/tesseract/wiki — then set `OCR_TESSERACT_PATH` in `backend/.env` |
| spaCy English model | `python -m spacy download en_core_web_sm` |
| EasyOCR models | Download automatically on first use |
| LibreOffice (optional) | https://www.libreoffice.org/ — used for DOCX→PDF when Word is unavailable |

---

## Database

- **Engine:** MySQL / MariaDB (via XAMPP)
- **Default name:** `peso_bay_laguna_project_db`
- **Schema:** `peso-bay-laguna-website/database/migrations/`
- **Full dump:** `peso_bay_laguna_project_db.sql` (schema + data)

### Option A — migrate from scratch (recommended for a clean install)

```powershell
cd peso-bay-laguna-website
php artisan migrate
```

### Option B — restore the included dump

```powershell
# create the database first
mysql -u root -e "CREATE DATABASE peso_bay_laguna_project_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# import
mysql -u root peso_bay_laguna_project_db < ..\peso_bay_laguna_project_db.sql
```

> **Privacy note:** the dump may contain real applicant information. Handle it in line with the **Data Privacy Act of 2012 (RA 10173)**.

---

## Running the Whole System

Start these in order, each in its own terminal:

```powershell
# 1. Flask AI backend
cd backend
.\.venv\Scripts\Activate.ps1
python wsgi.py                        # http://0.0.0.0:5000

# 2. Laravel web admin + API (+ queue worker + Vite)
cd peso-bay-laguna-website
composer run dev                      # http://<LAN-IP>:8000

# 3. Flutter mobile app
cd goscan_app
flutter run
```

Set both `backend/.env` → `NETWORK_HOST` and `peso-bay-laguna-website/.env` → `APP_URL` / `FLASK_BACKEND_URL` to the **same LAN IP** so all three pieces can talk to each other.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| Mobile app can't reach the API | Use your machine's LAN IP, not `localhost`. Confirm the phone is on the same Wi-Fi and allow port `8000` through Windows Firewall. |
| OCR returns empty text | Check `OCR_TESSERACT_PATH` in `backend/.env` and confirm Tesseract is installed. |
| `composer run dev` binds to the wrong IP | Edit the IP inside the `dev` script in `composer.json`. |
| `Class "..." not found` in Laravel | Run `composer dump-autoload` and `php artisan config:clear`. |
| Flutter build fails after pulling | Run `flutter clean` then `flutter pub get`. |
| `413 Request Entity Too Large` on upload | Increase `upload_max_filesize` / `post_max_size` in `php.ini`. |
| Detector model missing | Ensure `models/detector_best_tuned.pt` exists; it is committed to this repo. |

---

## License & Attribution

Developed as an academic capstone project for the **Public Employment Service Office, Bay, Laguna**.

Complies with:
- **Republic Act 10173** — Data Privacy Act of 2012
- **Republic Act 9547** — Special Program for Employment of Students (SPES)
- Applicable **DOLE** guidelines on SPES administration
- **ISO/IEC 25010** software quality standards
