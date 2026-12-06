from flask import request, jsonify, current_app
import os
import time
import uuid
import random
from werkzeug.utils import secure_filename
from . import bp
from .document_processor import (
    FirstSemRegFormProcessor, 
    SecondSemRegFormProcessor, 
    FirstSemCOGProcessor, 
    BirthCertificateProcessor, 
    BrgyIndigencyProcessor, 
    BaseDocumentProcessor
)
import sys
import logging
import traceback
import json

# Configure logger
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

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

def _handle_processing(processor_class, temp_path, user_info=None):
    try:
        processor = processor_class(temp_path)
        result = processor.process(user_info)
        return result
    except Exception as e:
        raise e

def _handle_ocr(processor_class, temp_path):
    try:
        processor = processor_class(temp_path)
        result = processor.extract_text()
        return result
    except Exception as e:
        raise e

def _save_temp_file(file):
    temp_dir = os.path.join(current_app.instance_path, 'temp_uploads')
    os.makedirs(temp_dir, exist_ok=True)
    original = secure_filename(getattr(file, "filename", "") or "")
    ext = os.path.splitext(original)[1].lower() if original else ""
    if ext not in [".jpg", ".jpeg", ".png", ".webp", ".bmp", ".tif", ".tiff"]:
        ext = ".jpg"
    temp_path = os.path.join(temp_dir, f"upload_{uuid.uuid4().hex}{ext}")
    file.save(temp_path)
    return temp_path

@bp.route('/process', methods=['POST'])
def process_document():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
        
    file = request.files['file']
    if file.filename == '':
        return jsonify({"error": "No selected file"}), 400

    document_type = request.form.get('document_type', 'generic')
    
    # User info for validation
    user_info = {
        'first_name': request.form.get('first_name', ''),
        'middle_name': request.form.get('middle_name', ''),
        'last_name': request.form.get('last_name', '')
    }
    
    temp_path = _save_temp_file(file)
    
    try:
        # Select processor based on document type
        if document_type == '1st_sem_regform':
            processor_class = FirstSemRegFormProcessor
        elif document_type == '2nd_sem_regform':
            processor_class = SecondSemRegFormProcessor
        elif document_type == '1st_sem_cog':
            processor_class = FirstSemCOGProcessor
        elif document_type == 'birth_certificate':
            processor_class = BirthCertificateProcessor
        elif document_type == 'brgy_indigency':
            processor_class = BrgyIndigencyProcessor
        else:
            processor_class = BaseDocumentProcessor
            
        result = _handle_processing(processor_class, temp_path, user_info)
        
        # Add metadata
        result['document_type'] = document_type
        result['filename'] = file.filename
        
        return jsonify(result)
        
    except Exception as e:
        current_app.logger.error(f"Error processing document: {str(e)}")
        current_app.logger.error(traceback.format_exc())
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

# --- Specific Routes for GoScan App ---

@bp.route('/process/brgy-indigency', methods=['POST'])
def process_brgy_indigency():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    
    user_info = {
        'first_name': request.form.get('first_name', ''),
        'middle_name': request.form.get('middle_name', ''),
        'last_name': request.form.get('last_name', '')
    }

    try:
        result = _handle_processing(BrgyIndigencyProcessor, temp_path, user_info)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/ocr/brgy-indigency', methods=['POST'])
def ocr_brgy_indigency():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    try:
        result = _handle_ocr(BrgyIndigencyProcessor, temp_path)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/process/1st-sem-regform', methods=['POST'])
def process_1st_sem_regform():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    user_info = {
        'first_name': request.form.get('first_name', ''),
        'middle_name': request.form.get('middle_name', ''),
        'last_name': request.form.get('last_name', '')
    }
    try:
        result = _handle_processing(FirstSemRegFormProcessor, temp_path, user_info)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/ocr/1st-sem-regform', methods=['POST'])
def ocr_1st_sem_regform():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    try:
        result = _handle_ocr(FirstSemRegFormProcessor, temp_path)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/process/2nd-sem-regform', methods=['POST'])
def process_2nd_sem_regform():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    user_info = {
        'first_name': request.form.get('first_name', ''),
        'middle_name': request.form.get('middle_name', ''),
        'last_name': request.form.get('last_name', '')
    }
    try:
        result = _handle_processing(SecondSemRegFormProcessor, temp_path, user_info)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/ocr/2nd-sem-regform', methods=['POST'])
def ocr_2nd_sem_regform():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    try:
        result = _handle_ocr(SecondSemRegFormProcessor, temp_path)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/process/1st-sem-cog', methods=['POST'])
def process_1st_sem_cog():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    user_info = {
        'first_name': request.form.get('first_name', ''),
        'middle_name': request.form.get('middle_name', ''),
        'last_name': request.form.get('last_name', '')
    }
    try:
        result = _handle_processing(FirstSemCOGProcessor, temp_path, user_info)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/ocr/1st-sem-cog', methods=['POST'])
def ocr_1st_sem_cog():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    try:
        result = _handle_ocr(FirstSemCOGProcessor, temp_path)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        _safe_remove(temp_path)

@bp.route('/process/birth-certificate', methods=['POST'])
def process_birth_certificate():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    try:
        result = _handle_processing(BirthCertificateProcessor, temp_path)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        if os.path.exists(temp_path):
            try: os.remove(temp_path) 
            except: pass

@bp.route('/ocr/birth-certificate', methods=['POST'])
def ocr_birth_certificate():
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
    file = request.files['file']
    temp_path = _save_temp_file(file)
    try:
        result = _handle_ocr(BirthCertificateProcessor, temp_path)
        return jsonify(result)
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        if os.path.exists(temp_path):
            try: os.remove(temp_path) 
            except: pass


@bp.route('/detect-seal', methods=['POST'])
def detect_seal_only():
    """
    Endpoint for debugging/testing just the seal detection
    """
    if 'file' not in request.files:
        return jsonify({"error": "No file part"}), 400
        
    file = request.files['file']
    temp_path = _save_temp_file(file)
    
    try:
        processor = BaseDocumentProcessor(temp_path)
        seals = processor.detect_dry_seal()
        stamps = processor.detect_ink_stamp()
        return jsonify({"seals": seals, "stamps": stamps})
    except Exception as e:
        return jsonify({"error": str(e)}), 500
    finally:
        if os.path.exists(temp_path):
            try:
                os.remove(temp_path)
            except Exception:
                pass
