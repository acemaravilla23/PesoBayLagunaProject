from flask import request, jsonify

from . import bp
from .service import extract


@bp.post("/extract")
def extract_info():
    data = request.get_json(silent=True) or {}
    text = data.get("text", "")
    if not text:
        return jsonify({"error": "Provide JSON with 'text' field."}), 400

    result = extract(text)
    return jsonify(result), 200
