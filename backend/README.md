# PESO Bay Laguna — Flask AI Backend

Internal AI service for the PESO Bay Laguna project. It is called by the **Laravel admin** (`peso-bay-laguna-website`) and the **GoScan mobile app** (`goscan_app`).

It provides four capabilities:

| Blueprint | Purpose |
|---|---|
| `ocr/` | Extract text from scanned documents (Tesseract / EasyOCR) |
| `nlp/` | Extract entities and keywords from text (spaCy) |
| `documents/` | Render DOCX templates into PDFs |
| `validation/` | Validate specific documents (registration forms, barangay indigency, school certification) |
| `detector/` | YOLOv8 detection of **logos, stamps, and dry seals** for document authenticity checks |

---

## Requirements

- Python 3.10+ (developed on 3.13)
- Tesseract OCR — https://github.com/UB-Mannheim/tesseract/wiki
- Microsoft Word **or** LibreOffice (for DOCX → PDF)
- A CUDA-capable GPU is optional; the detector also runs on CPU

---

## Setup

```powershell
cd backend

# 1. Virtual environment
python -m venv .venv
.\.venv\Scripts\Activate.ps1

# 2. Dependencies
pip install -r requirements.txt

# 3. Language model
python -m spacy download en_core_web_sm

# 4. Environment
Copy-Item .env.example .env
#    -> set NETWORK_HOST, OCR_TESSERACT_PATH, TEMPLATES_DIR

# 5. Run
python wsgi.py
```

Server defaults to `http://0.0.0.0:5000`. Verify with `GET /health/`.

---

## Configuration

All settings come from `.env` (loaded via `python-dotenv`).

| Variable | Description |
|---|---|
| `FLASK_CONFIG` | `development` \| `production` \| `testing` |
| `SECRET_KEY` | Flask secret key |
| `NETWORK_HOST` | LAN IP of the machine running Laravel |
| `LARAVEL_PORT` | Laravel port (default `8000`) |
| `ALLOWED_ORIGINS` | Optional CORS list; defaults to `LARAVEL_BASE_URL` |
| `SERVER_HOST` / `SERVER_PORT` | Flask bind address / port |
| `OCR_TESSERACT_PATH` | Path to `tesseract.exe` on Windows |
| `TEMPLATES_DIR` | Folder containing the DOCX templates |

---

## Endpoints

### Health

```
GET /health/   ->  { "status": "ok" }
```

### OCR

```
POST /api/ocr/scan
Form-data: file (image), lang (optional, default "eng")
Returns:   { "text": "...", "warning": "..." }
```

### NLP

```
POST /api/nlp/extract
JSON:    { "text": "string" }
Returns: { "entities": ["TYPE:text"], "keywords": ["..."] }
```

### Documents

```
POST /api/documents/render-pdf
JSON: {
  "template": "application_form.docx",
  "data": { "firstname": "Juan", "...": "..." },
  "filename": "Application.pdf",
  "download": true
}
Returns: a PDF file, or base64 when "download": false
```

### Detector (logo / stamp / dry seal)

Routes live in `app/blueprints/detector/routes.py`. They accept an uploaded document image, run YOLOv8 inference, and report whether the expected logo, stamp, and dry seal are present.

---

## Examples

```powershell
# OCR
curl -X POST -F "file=@C:/path/to/image.jpg" http://localhost:5000/api/ocr/scan

# NLP
curl -X POST -H "Content-Type: application/json" -d '{\"text\":\"My name is Juan from Laguna.\"}' http://localhost:5000/api/nlp/extract

# DOCX -> PDF
curl -X POST -H "Content-Type: application/json" -d '{\"template\":\"application_form.docx\",\"data\":{\"firstname\":\"Juan\",\"lastname\":\"Dela Cruz\"}}' -o Application.pdf http://localhost:5000/api/documents/render-pdf
```

---

## Laravel Integration

```php
// OCR
$response = Http::attach('file', file_get_contents($path), basename($path))
    ->post('http://localhost:5000/api/ocr/scan', ['lang' => 'eng']);

// NLP
$response = Http::post('http://localhost:5000/api/nlp/extract', ['text' => $text]);

// DOCX -> PDF download
$response = Http::post('http://localhost:5000/api/documents/render-pdf', [
    'template' => 'application_form.docx',
    'data'     => ['firstname' => $user->first_name, 'lastname' => $user->last_name],
    'filename' => 'Application.pdf',
    'download' => true,
]);

if ($response->successful()) {
    return response($response->body(), 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="Application.pdf"',
    ]);
}
```

---

## Document Detector (`app/blueprints/detector`)

### What is in this repository

| Path | Committed? | Notes |
|---|---|---|
| `models/detector_best.pt` | ✅ yes | Trained weights (~21.5 MB) |
| `models/detector_best_tuned.pt` | ✅ yes | Tuned weights, used by default (~21.5 MB) |
| `datasets/` | ❌ no | ~1 GB of training images — excluded from Git |
| `runs/` | ❌ no | Training checkpoints and metrics — regenerate |
| `yolov8s.pt` | ❌ no | Base weights, auto-downloaded by Ultralytics |
| `test_datasets/` | ❌ no | Sample test images |

### Inference (works out of the box with the committed weights)

```powershell
cd app/blueprints/detector
python infer.py
```

### Training / tuning

```powershell
# 1. Restore the dataset into datasets/detector/ (see root README)
# 2. Confirm paths in data.yaml
# 3. Train
python train.py
python tuning_train.py
```

Outputs are written to `runs/detect/` (git-ignored).

### Other scripts

| File | Purpose |
|---|---|
| `app.py` | Standalone detector app |
| `routes.py` | Flask blueprint routes |
| `document_processor.py` | Full document processing pipeline |
| `cv_module/` | `detector.py`, `preprocessing.py`, `verification.py` |
| `labeling/labeling_app.py` | Labeling tool |
| `fix_leakage.py` | Dataset leakage check between train/val |
| `test.py`, `verify_fix.py` | Sanity and regression checks |
| `upload_tool.py` | Dataset upload helper |

---

## Project Structure

```
backend/
├── app/
│   ├── __init__.py          # app factory, config, blueprint registration, CORS
│   ├── extensions.py
│   └── blueprints/
│       ├── health/
│       ├── ocr/
│       ├── nlp/
│       ├── documents/
│       ├── validation/      # per-document validators
│       ├── detector/        # YOLO logo/stamp/seal detection
│       └── document/        # DOCX templates
├── config.py
├── wsgi.py                  # entry point
├── requirements.txt
└── .env.example
```

---

## Troubleshooting

| Problem | Fix |
|---|---|
| OCR returns empty text | Check `OCR_TESSERACT_PATH`; confirm Tesseract is installed and on PATH |
| `Can't find model 'en_core_web_sm'` | `python -m spacy download en_core_web_sm` |
| PDF conversion fails | Install Microsoft Word, or LibreOffice (the service falls back to `soffice --headless`) |
| Detector reports missing weights | Confirm `models/detector_best_tuned.pt` exists in the repo |
| CORS errors from the web app | Set `ALLOWED_ORIGINS` in `.env` to include the Laravel origin |
| CUDA out of memory | Run the detector on CPU or reduce the inference image size |
