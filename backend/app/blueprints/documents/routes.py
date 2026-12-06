import base64
from flask import request, jsonify, send_file, current_app
from io import BytesIO
import os
import json
import time
import uuid
import random
from werkzeug.utils import secure_filename

from . import bp
from .service import render_docx_to_pdf_bytes, DocumentRenderError
from app.blueprints.detector.document_processor import FirstSemRegFormProcessor, SecondSemRegFormProcessor, BirthCertificateProcessor, BaseDocumentProcessor, FirstSemCOGProcessor, BrgyIndigencyProcessor

# --- Helper for temp file handling ---
def _safe_remove(path: str) -> None:
    for i in range(6):
        try:
            if os.path.exists(path):
                os.remove(path)
            return
        except PermissionError:
            time.sleep(0.05 * (2**i) + random.random() * 0.02)
        except Exception:
            return

def _temp_upload_path(file_storage) -> str:
    temp_dir = os.path.join(current_app.instance_path, 'temp_uploads')
    os.makedirs(temp_dir, exist_ok=True)
    original = secure_filename(getattr(file_storage, "filename", "") or "")
    ext = os.path.splitext(original)[1].lower() if original else ""
    if ext not in [".jpg", ".jpeg", ".png", ".webp", ".bmp", ".tif", ".tiff", ".pdf"]:
        ext = ".jpg"
    return os.path.join(temp_dir, f"upload_{uuid.uuid4().hex}{ext}")

def _process_with_temp_file(file_storage, processor_cls, method_name="process", method_args=None, save_processed=False):
    if not file_storage:
        return {"error": "No file uploaded"}, 400
    
    temp_path = _temp_upload_path(file_storage)
    
    # Handle file storage
    file_storage.seek(0)
    file_storage.save(temp_path)
    
    try:
        processor = processor_cls(temp_path)
        
        if method_name == "verify":
            result = processor.verify(method_args or {})
        elif method_name == "process":
            # Check if processor.process accepts arguments (or just try passing them if we know our processors support it)
            # Our updated BaseDocumentProcessor supports declared_data
            if method_args:
                 result = processor.process(method_args)
            else:
                 result = processor.process()
        else:
            # Fallback for other methods if any
            result = getattr(processor, method_name)()
            
        # If the frontend expects file URLs/saving (legacy behavior for /process/*)
        if save_processed:
             # We simulate the old behavior by returning what we can
             # The old behavior saved files to specific dirs and returned URLs
             # We will just return the base64 and let the frontend handle it if possible
             # Or we could save it if strict backward compatibility is needed.
             # Given the user wants to "remove image_processing", we assume they want the new logic.
             # Prefer overlay image (with boxes + legend); fall back to preview if missing
             result["processed_image_base64"] = result.get("overlay_image_base64") or result.get("preview_image_base64")
             result["original_filename"] = file_storage.filename
             result["success"] = True
             
        return result
        
    except Exception as e:
        current_app.logger.error(f"Error processing document: {str(e)}")
        return {"error": str(e)}, 500
    finally:
        try:
            file_storage.stream.close()
        except Exception:
            pass
        _safe_remove(temp_path)

@bp.post("/render-pdf")
def render_pdf():
    payload = request.get_json(silent=True) or {}
    template = payload.get("template")
    data = payload.get("data") or {}
    filename = payload.get("filename") or "document.pdf"
    download = bool(payload.get("download", True))

    try:
        current_app.logger.info(
            "render-pdf request: content_type=%s is_json=%s ip=%s keys=%s template=%s filename=%s download=%s",
            request.content_type,
            request.is_json,
            request.remote_addr,
            list(payload.keys()),
            template,
            filename,
            download,
        )
    except Exception:
        pass

    if not template:
        return jsonify({"error": "Provide 'template' filename (.docx) and 'data'"}), 400

    try:
        pdf_bytes = render_docx_to_pdf_bytes(template, data)
    except DocumentRenderError as e:
        return jsonify({"error": str(e)}), 400

    bio = BytesIO(pdf_bytes)
    if download:
        return send_file(bio, mimetype="application/pdf", as_attachment=True, download_name=filename)
    else:
        return jsonify({"pdf_base64": base64.b64encode(pdf_bytes).decode("ascii")})

@bp.post("/ocr/birth-certificate")
def ocr_birth_certificate():
    file = request.files.get("file")
    result = _process_with_temp_file(file, BirthCertificateProcessor, "process")
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200



@bp.post("/ocr/1st-sem-regform")
def ocr_first_sem_regform():
    file = request.files.get("file")
    result = _process_with_temp_file(file, FirstSemRegFormProcessor, "process")
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/process/birth-certificate")
def process_birth_certificate():
    file = request.files.get("file")
    # Enable save_processed compatibility mode
    result = _process_with_temp_file(file, BirthCertificateProcessor, "process", save_processed=True)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/process/1st-sem-regform")
def process_first_sem_regform():
    file = request.files.get("file")
    
    # Extract declared data from form for validation
    declared_data = {}
    if request.form:
        declared_data = {
            "first_name": request.form.get("first_name", ""),
            "last_name": request.form.get("last_name", ""),
            "middle_name": request.form.get("middle_name", ""),
        }
        
    # Enable save_processed compatibility mode
    result = _process_with_temp_file(file, FirstSemRegFormProcessor, "process", method_args=declared_data, save_processed=True)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/verify/birth-certificate")
def verify_birth_certificate():
    file = request.files.get("file")
    payload = request.get_json(silent=True) or {}
    declared = payload.get("declared_data") or {}
    
    if not declared and request.form:
        raw = request.form.get("declared_data")
        try:
            if raw:
                declared = json.loads(raw)
        except Exception:
            declared = {}

    result = _process_with_temp_file(file, BirthCertificateProcessor, "verify", method_args=declared)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/verify/1st-sem-regform")
def verify_first_sem_regform():
    # Adding this endpoint for consistency, assuming it might be needed
    file = request.files.get("file")
    payload = request.get_json(silent=True) or {}
    declared = payload.get("declared_data") or {}
    
    if not declared and request.form:
        raw = request.form.get("declared_data")
        try:
            if raw:
                declared = json.loads(raw)
        except Exception:
            declared = {}

    result = _process_with_temp_file(file, FirstSemRegFormProcessor, "verify", method_args=declared)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/ocr/2nd-sem-regform")
def ocr_second_sem_regform():
    file = request.files.get("file")
    result = _process_with_temp_file(file, SecondSemRegFormProcessor, "process")
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/process/2nd-sem-regform")
def process_second_sem_regform():
    file = request.files.get("file")
    
    # Extract declared data from form for validation
    declared_data = {}
    if request.form:
        declared_data = {
            "first_name": request.form.get("first_name", ""),
            "last_name": request.form.get("last_name", ""),
            "middle_name": request.form.get("middle_name", ""),
        }
        
    # Enable save_processed compatibility mode
    result = _process_with_temp_file(file, SecondSemRegFormProcessor, "process", method_args=declared_data, save_processed=True)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/verify/2nd-sem-regform")
def verify_second_sem_regform():
    # Adding this endpoint for consistency, assuming it might be needed
    file = request.files.get("file")
    payload = request.get_json(silent=True) or {}
    declared = payload.get("declared_data") or {}
    
    if not declared and request.form:
        raw = request.form.get("declared_data")
        try:
            if raw:
                declared = json.loads(raw)
        except Exception:
            declared = {}

    result = _process_with_temp_file(file, SecondSemRegFormProcessor, "verify", method_args=declared)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/ocr/1st-sem-cog")
def ocr_first_sem_cog():
    file = request.files.get("file")
    result = _process_with_temp_file(file, FirstSemCOGProcessor, "process")
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/process/1st-sem-cog")
def process_first_sem_cog():
    file = request.files.get("file")
    
    # Extract declared data from form for validation
    declared_data = {}
    if request.form:
        declared_data = {
            "first_name": request.form.get("first_name", ""),
            "last_name": request.form.get("last_name", ""),
            "middle_name": request.form.get("middle_name", ""),
        }
        
    # Enable save_processed compatibility mode
    result = _process_with_temp_file(file, FirstSemCOGProcessor, "process", method_args=declared_data, save_processed=True)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/verify/1st-sem-cog")
def verify_first_sem_cog():
    # Adding this endpoint for consistency, assuming it might be needed
    file = request.files.get("file")
    payload = request.get_json(silent=True) or {}
    declared = payload.get("declared_data") or {}
    
    if not declared and request.form:
        raw = request.form.get("declared_data")
        try:
            if raw:
                declared = json.loads(raw)
        except Exception:
            declared = {}

    result = _process_with_temp_file(file, FirstSemCOGProcessor, "verify", method_args=declared)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200



@bp.post("/ocr/brgy-indigency")
def ocr_brgy_indigency():
    file = request.files.get("file")
    result = _process_with_temp_file(file, BrgyIndigencyProcessor, "process")
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/process/brgy-indigency")
def process_brgy_indigency():
    file = request.files.get("file")
    
    # Extract declared data from form for validation
    declared_data = {}
    if request.form:
        declared_data = {
            "first_name": request.form.get("first_name", ""),
            "last_name": request.form.get("last_name", ""),
            "middle_name": request.form.get("middle_name", ""),
            "municipality": request.form.get("municipality", ""),
            "province": request.form.get("province", ""),
            "barangay": request.form.get("barangay", "")
        }
        
    # Enable save_processed compatibility mode
    result = _process_with_temp_file(file, BrgyIndigencyProcessor, "process", method_args=declared_data, save_processed=True)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200

@bp.post("/verify/brgy-indigency")
def verify_brgy_indigency():
    file = request.files.get("file")
    payload = request.get_json(silent=True) or {}
    declared = payload.get("declared_data") or {}
    
    if not declared and request.form:
        raw = request.form.get("declared_data")
        try:
            if raw:
                declared = json.loads(raw)
        except Exception:
            declared = {}

    result = _process_with_temp_file(file, BrgyIndigencyProcessor, "verify", method_args=declared)
    if isinstance(result, tuple): return jsonify(result[0]), result[1]
    return jsonify(result), 200
