from flask import request, jsonify, current_app

from . import bp
from .service import extract_text


@bp.post("/scan")
def scan():
    file = request.files.get("file")
    if not file:
        return jsonify({"error": "No file uploaded. Use 'file' field."}), 400

    lang = request.form.get("lang", "eng")
    tesseract_path = current_app.config.get("OCR_TESSERACT_PATH")
    result = extract_text(file, tesseract_path, lang)
    return jsonify(result), 200
