from flask import jsonify

from . import bp


@bp.get("/")
def health():
    return jsonify({"status": "ok"}), 200
