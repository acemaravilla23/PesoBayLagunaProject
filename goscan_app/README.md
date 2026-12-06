# GoScan — PESO Bay Laguna Mobile App

Flutter mobile client for the PESO Bay Laguna SPES system. It serves two audiences:

- **New Applicants** — encode personal, family, education, and contact information; submit requirements; view exam/interview schedules.
- **Scholars** — view availments, deployment, allowance, and renewal status.

It also provides **GoScan**, a camera-based document capture flow that sends uploads to the AI backend for OCR and authenticity verification.

---

## Requirements

- Flutter SDK 3.7+ (Dart `^3.7.2`)
- Android Studio + Android SDK (for Android builds)
- A running Laravel instance reachable over your local network

---

## Setup

### 1. Install packages

```powershell
cd goscan_app
flutter pub get
```

### 2. Configure the server address

Edit [lib/config/api_config.dart](lib/config/api_config.dart) — this is the **only** place you should need to change:

```dart
static const String serverIp   = '192.168.1.10';  // your machine's LAN IP
static const String serverPort = '8000';
static const String protocol   = 'http';
```

> Use `ipconfig` (Windows) to find your IPv4 address. **Do not use `localhost`** — the phone is a separate device on the network.

[lib/config/network_config.dart](lib/config/network_config.dart) reuses this IP to reach the Flask backend on port `5000` for document template downloads.

| Target | Address to use |
|---|---|
| Physical device | Your machine's LAN IP, e.g. `http://192.168.1.10:8000/api` |
| Android emulator | `http://10.0.2.2:8000/api` |
| iOS simulator | `http://localhost:8000/api` |

### 3. Run

```powershell
flutter run                 # debug, on a connected device/emulator
flutter build apk --release # release APK
```

---

## Project Structure

```
lib/
├── config/
│   ├── api_config.dart          # Laravel server address (EDIT ME)
│   └── network_config.dart      # Flask backend + template download URLs
├── features/
│   ├── auth/                    # splash, login, register, forgot/reset password
│   ├── chat/                    # conversation list + chat room
│   ├── goscan/                  # camera capture, processing, scan results
│   │   └── screens/<doctype>/   # per-document preview screens
│   ├── new_applicant/           # applicant home + info forms + To Submit
│   └── scholar/                 # dashboard, availment, deployment, allowance
├── models/                      # document_type, goscan_result
├── services/                    # api, auth, chat, document, goscan, nlp, ocr, spes
├── utils/                       # network helpers
└── main.dart                    # entry point
```

### Key services

| Service | Responsibility |
|---|---|
| `api_service.dart` | Base HTTP client for the Laravel API |
| `auth_service.dart` | Login, registration, session/user state |
| `chat_service.dart` | Conversations and messages |
| `goscan_service.dart` | Document capture upload flow |
| `ocr_service.dart` | Calls the Flask OCR endpoint |
| `nlp_service.dart` | Calls the Flask NLP endpoint |
| `document_service.dart` | Document templates and submission |
| `spes_service.dart` | SPES/availment data |
| `scholarship_service.dart` | Scholar-specific endpoints |

---

## Assets

| Folder | Contents |
|---|---|
| `assets/images/` | `peso_logo.png`, `peso_illustration.png` |
| `assets/documents/` | SPES forms and checklists (DOCX/PDF) |
| `fonts/Poppins`, `fonts/Inter` | Bundled typefaces (declared in `pubspec.yaml`) |

---

## Troubleshooting

| Problem | Fix |
|---|---|
| Socket / connection error | Verify `serverIp` in `api_config.dart`, confirm the phone is on the same Wi-Fi, and allow port `8000` in Windows Firewall. |
| "Not logged in" shown while logged in | Log out and log in again to refresh the session; confirm the API is reachable. |
| Camera / scan screen is blank | Grant camera permission in Android settings. |
| Build errors after pulling changes | `flutter clean` then `flutter pub get`. |
| Gradle build fails | `cd android; .\gradlew clean` then rebuild. |

---

## Related Components

- [`../peso-bay-laguna-website`](../peso-bay-laguna-website) — Laravel admin + API (this app's backend)
- [`../backend`](../backend) — Flask AI backend (OCR / NLP / document verification)
