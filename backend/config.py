import os


class BaseConfig:
    SECRET_KEY = os.getenv("SECRET_KEY", "change-me")
    DEBUG = False
    TESTING = False
    JSON_SORT_KEYS = False
    MAX_CONTENT_LENGTH = int(os.getenv("MAX_CONTENT_LENGTH", 16 * 1024 * 1024))

    # Integration defaults
    NETWORK_HOST = os.getenv("NETWORK_HOST", "127.0.0.1")
    LARAVEL_PORT = int(os.getenv("LARAVEL_PORT", "8000"))
    LARAVEL_BASE_URL = os.getenv("LARAVEL_BASE_URL", f"http://{NETWORK_HOST}:{LARAVEL_PORT}")
    ALLOWED_ORIGINS = os.getenv("ALLOWED_ORIGINS", LARAVEL_BASE_URL)

    # OCR tool (Windows path to tesseract.exe)
    OCR_TESSERACT_PATH = os.getenv("OCR_TESSERACT_PATH", "")

    # Server
    SERVER_HOST = os.getenv("SERVER_HOST", NETWORK_HOST)
    SERVER_PORT = int(os.getenv("SERVER_PORT", "5000"))

    _BASE_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
    UPLOAD_DOCUMENTS_DIR = os.getenv(
        "UPLOAD_DOCUMENTS_DIR",
        os.path.join(_BASE_DIR, "peso-bay-laguna-website", "public", "uploads", "documents"),
    )
    PROCESSED_DOCS_DIR = os.getenv(
        "PROCESSED_DOCS_DIR",
        os.path.join(_BASE_DIR, "peso-bay-laguna-website", "public", "uploads", "processed_docs"),
    )

    # Templates directory (Word .docx templates)
    # Default to the actual bundled templates under the documents blueprint,
    # which contains files like 'APPLICATION-FORM-SPES-FORM-2.docx'.
    # Can be overridden via env var TEMPLATES_DIR if needed.
    TEMPLATES_DIR = os.getenv(
        "TEMPLATES_DIR",
        os.path.abspath(
            os.path.join(
                os.path.dirname(__file__),
                "app",
                "blueprints",
                "document",
            )
        ),
    )


class DevelopmentConfig(BaseConfig):
    DEBUG = True


class ProductionConfig(BaseConfig):
    DEBUG = False


class TestingConfig(BaseConfig):
    TESTING = True
    DEBUG = True
