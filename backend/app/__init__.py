import os
from flask import Flask
from dotenv import load_dotenv

from .extensions import cors

try:
    from PIL import Image as _PILImage
    if not hasattr(_PILImage, "ANTIALIAS"):
        if hasattr(_PILImage, "Resampling"):
            _PILImage.ANTIALIAS = _PILImage.Resampling.LANCZOS
        elif hasattr(_PILImage, "LANCZOS"):
            _PILImage.ANTIALIAS = _PILImage.LANCZOS
except Exception:
    _PILImage = None


def create_app(config_name: str | None = None) -> Flask:
    load_dotenv()

    app = Flask(__name__, instance_relative_config=False)

    config_map = {
        "development": "DevelopmentConfig",
        "production": "ProductionConfig",
        "testing": "TestingConfig",
    }

    selected = config_name or os.getenv("FLASK_CONFIG") or "development"
    app.config.from_object(f"config.{config_map.get(selected, 'DevelopmentConfig')}")

    # Configure CORS
    allowed = app.config.get("ALLOWED_ORIGINS")
    if isinstance(allowed, str):
        allowed_list = [o.strip() for o in allowed.split(",") if o.strip()]
    else:
        allowed_list = allowed or ["*"]

    cors.init_app(app, resources={r"/*": {"origins": allowed_list}})

    # Register blueprints
    from .blueprints.health import bp as health_bp
    from .blueprints.ocr import bp as ocr_bp
    from .blueprints.nlp import bp as nlp_bp
    from .blueprints.documents import bp as documents_bp
    from .blueprints.detector import bp as detector_bp

    app.register_blueprint(health_bp, url_prefix="/health")
    app.register_blueprint(ocr_bp, url_prefix="/api/ocr")
    app.register_blueprint(nlp_bp, url_prefix="/api/nlp")
    app.register_blueprint(documents_bp, url_prefix="/api/documents")
    app.register_blueprint(detector_bp, url_prefix="/api/detector")

    return app
