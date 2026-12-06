import cv2
import numpy as np
import pytesseract
import os
import re
import base64
from typing import Dict, List, Any, Optional
import time
import logging
import importlib.util

try:
    import easyocr
    _easyocr_reader = easyocr.Reader(["en"], gpu=False)
except Exception:
    easyocr = None
    _easyocr_reader = None

# Configure logger
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

from .cv_module.preprocessing import apply_preprocessing
from .cv_module.detector import get_dry_seal_model, get_stamp_model

# Dynamic import for validator due to numeric folder name
try:
    # Use spec_from_file_location to handle "1st_sem_regform" which is invalid syntax for dot notation
    current_dir = os.path.dirname(os.path.abspath(__file__))
    # Go up from detector -> blueprints
    blueprints_dir = os.path.dirname(os.path.dirname(current_dir))
    validator_path = os.path.join(blueprints_dir, "blueprints", "validation", "1st_sem_regform", "validator.py")
    
    # Fallback if path structure is different (e.g. if current_dir is inside app/blueprints/detector)
    if not os.path.exists(validator_path):
         # try relative to app root
         validator_path = os.path.join(os.getcwd(), "app", "blueprints", "validation", "1st_sem_regform", "validator.py")

    if os.path.exists(validator_path):
        spec = importlib.util.spec_from_file_location("validator", validator_path)
        val_module = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(val_module)
        validate_1st_sem_regform = val_module.validate_1st_sem_regform
        logger.info(f"Successfully loaded validator from {validator_path}")
    else:
        logger.error(f"Validator file not found at {validator_path}")
        raise FileNotFoundError(f"Validator not found at {validator_path}")

except Exception as e:
    logger.error(f"Failed to import validator: {e}")
    def validate_1st_sem_regform(extracted_data, user_info):
        return {}

# Dynamic import for 2nd sem validator
try:
    current_dir = os.path.dirname(os.path.abspath(__file__))
    blueprints_dir = os.path.dirname(os.path.dirname(current_dir))
    validator_path_2nd = os.path.join(blueprints_dir, "blueprints", "validation", "2nd_sem_regform", "validator.py")
    
    if not os.path.exists(validator_path_2nd):
         validator_path_2nd = os.path.join(os.getcwd(), "app", "blueprints", "validation", "2nd_sem_regform", "validator.py")

    if os.path.exists(validator_path_2nd):
        spec_2nd = importlib.util.spec_from_file_location("validator_2nd", validator_path_2nd)
        val_module_2nd = importlib.util.module_from_spec(spec_2nd)
        spec_2nd.loader.exec_module(val_module_2nd)
        validate_2nd_sem_regform = val_module_2nd.validate_2nd_sem_regform
        logger.info(f"Successfully loaded validator from {validator_path_2nd}")
    else:
        logger.warning(f"Validator file not found at {validator_path_2nd}")
        validate_2nd_sem_regform = None

except Exception as e:
    logger.error(f"Failed to import 2nd sem validator: {e}")
    def validate_2nd_sem_regform(extracted_data, user_info):
        return {}

# Dynamic import for 1st sem cog validator
try:
    current_dir = os.path.dirname(os.path.abspath(__file__))
    blueprints_dir = os.path.dirname(os.path.dirname(current_dir))
    validator_path_cog = os.path.join(blueprints_dir, "blueprints", "validation", "1st_sem_cog", "validator.py")
    
    if not os.path.exists(validator_path_cog):
         validator_path_cog = os.path.join(os.getcwd(), "app", "blueprints", "validation", "1st_sem_cog", "validator.py")

    if os.path.exists(validator_path_cog):
        spec_cog = importlib.util.spec_from_file_location("validator_cog", validator_path_cog)
        val_module_cog = importlib.util.module_from_spec(spec_cog)
        spec_cog.loader.exec_module(val_module_cog)
        validate_1st_sem_cog = val_module_cog.validate_1st_sem_cog
        logger.info(f"Successfully loaded validator from {validator_path_cog}")
    else:
        logger.warning(f"Validator file not found at {validator_path_cog}")
        validate_1st_sem_cog = None

except Exception as e:
    logger.error(f"Failed to import 1st sem cog validator: {e}")
    def validate_1st_sem_cog(extracted_data, user_info):
        return {}

# Dynamic import for brgy indigency validator
try:
    current_dir = os.path.dirname(os.path.abspath(__file__))
    blueprints_dir = os.path.dirname(os.path.dirname(current_dir))
    validator_path_indigency = os.path.join(blueprints_dir, "blueprints", "validation", "brgy_indigency", "validator.py")
    
    if not os.path.exists(validator_path_indigency):
         validator_path_indigency = os.path.join(os.getcwd(), "app", "blueprints", "validation", "brgy_indigency", "validator.py")

    if os.path.exists(validator_path_indigency):
        spec_indigency = importlib.util.spec_from_file_location("validator_indigency", validator_path_indigency)
        val_module_indigency = importlib.util.module_from_spec(spec_indigency)
        spec_indigency.loader.exec_module(val_module_indigency)
        validate_brgy_indigency = val_module_indigency.validate_brgy_indigency
        logger.info(f"Successfully loaded validator from {validator_path_indigency}")
    else:
        logger.warning(f"Validator file not found at {validator_path_indigency}")
        validate_brgy_indigency = None

except Exception as e:
    logger.error(f"Failed to import brgy indigency validator: {e}")
    def validate_brgy_indigency(extracted_data, user_info):
        return {}


class BaseDocumentProcessor:
    def __init__(self, image_path: str):
        self.image_path = image_path
        self.original_image = cv2.imread(image_path)
        if self.original_image is None:
            raise ValueError(f"Could not read image at {image_path}")
        
        # Resize for processing efficiency (max dim 2000)
        h, w = self.original_image.shape[:2]
        max_dim = 2000
        self.scale_factor = 1.0
        
        if max(h, w) > max_dim:
            self.scale_factor = max_dim / max(h, w)
            new_w = int(w * self.scale_factor)
            new_h = int(h * self.scale_factor)
            self.processing_image = cv2.resize(self.original_image, (new_w, new_h), interpolation=cv2.INTER_AREA)
            # Invert scale factor for restoring coordinates
            self.coord_scale = 1.0 / self.scale_factor
        else:
            self.processing_image = self.original_image.copy()
            self.coord_scale = 1.0
        
        # User's preferred preprocessing (Grayscale -> CLAHE only)
        self.preprocessed_image = apply_preprocessing(self.processing_image)

    def _scale_box(self, box: Dict[str, int]) -> Dict[str, int]:
        """Scales a box back to original image coordinates."""
        return {
            "x": int(box["x"] * self.coord_scale),
            "y": int(box["y"] * self.coord_scale),
            "w": int(box["w"] * self.coord_scale),
            "h": int(box["h"] * self.coord_scale)
        }
    
    def _to_processing_coords(self, box: Dict[str, int]) -> Dict[str, int]:
        return {
            "x": int(box["x"] * (1.0 / self.coord_scale)),
            "y": int(box["y"] * (1.0 / self.coord_scale)),
            "w": int(box["w"] * (1.0 / self.coord_scale)),
            "h": int(box["h"] * (1.0 / self.coord_scale)),
        }
    
    def _generate_overlay(self, text_boxes: List[Dict[str, Any]], seals: List[Dict[str, Any]], stamps: List[Dict[str, Any]], show_legend: bool = False) -> str:
        img = self.preprocessed_image.copy()
        h_img, w_img = img.shape[:2]
        green = (129, 185, 16)
        amber = (11, 158, 245)
        purple = (237, 58, 124)
        for tb in text_boxes or []:
            b = tb.get("box")
            if not b: continue
            pb = self._to_processing_coords(b)
            x1, y1 = pb["x"], pb["y"]
            x2, y2 = pb["x"] + pb["w"], pb["y"] + pb["h"]
            cv2.rectangle(img, (x1, y1), (x2, y2), green, 2)
        for st in stamps or []:
            b = st.get("box")
            if not b: continue
            pb = self._to_processing_coords(b)
            x1, y1 = pb["x"], pb["y"]
            x2, y2 = pb["x"] + pb["w"], pb["y"] + pb["h"]
            cv2.rectangle(img, (x1, y1), (x2, y2), amber, 2)
            label = str(st.get("label") or "Stamp")
            cv2.putText(img, label, (x1, max(0, y1 - 5)), cv2.FONT_HERSHEY_SIMPLEX, 0.5, amber, 1, cv2.LINE_AA)
        for se in seals or []:
            b = se.get("box")
            if not b: continue
            pb = self._to_processing_coords(b)
            x1, y1 = pb["x"], pb["y"]
            x2, y2 = pb["x"] + pb["w"], pb["y"] + pb["h"]
            cv2.rectangle(img, (x1, y1), (x2, y2), purple, 2)
            
        if show_legend:
            legend_w = min(320, int(w_img * 0.35))
            legend_h = 90
            pad = 10
            cv2.rectangle(img, (pad, pad), (pad + legend_w, pad + legend_h), (255, 255, 255), -1)
            cv2.circle(img, (pad + 15, pad + 20), 6, green, -1)
            cv2.putText(img, "Text", (pad + 30, pad + 24), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (60, 60, 60), 1, cv2.LINE_AA)
            cv2.circle(img, (pad + 15, pad + 50), 6, amber, -1)
            cv2.putText(img, "Stamp", (pad + 30, pad + 54), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (60, 60, 60), 1, cv2.LINE_AA)
            cv2.circle(img, (pad + 15, pad + 80), 6, purple, -1)
            cv2.putText(img, "Dry Seal", (pad + 30, pad + 84), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (60, 60, 60), 1, cv2.LINE_AA)
            
        _, buffer = cv2.imencode('.jpg', img)
        return base64.b64encode(buffer).decode('utf-8')
    
    def _ocr_roi_text(self, roi: np.ndarray) -> str:
        if roi.size == 0:
            return ""
        if _easyocr_reader is not None:
            res = _easyocr_reader.readtext(roi)
            parts = []
            for item in res:
                if len(item) != 3:
                    continue
                text = item[1]
                if not text or text.strip() == "":
                    continue
                parts.append(text)
            return " ".join(parts).upper()
        roi_gray = cv2.cvtColor(roi, cv2.COLOR_BGR2GRAY)
        try:
            text = pytesseract.image_to_string(roi_gray, config="--psm 6")
        except Exception:
            return ""
        return text.upper()
        
    def detect_dry_seal(self) -> List[Dict[str, Any]]:
        """
        Detects dry seals using the custom trained YOLO model via cv_module.
        """
        dry_model = get_dry_seal_model()
        detections = []
        
        if dry_model:
            # Predict on processing_image (color/raw resized) to match test.py
            # Class 1 = dry_seal based on test.py
            results = dry_model.predict(
                source=self.processing_image,
                conf=0.25, # Match test.py confidence
                iou=0.45,
                classes=[1], 
                verbose=False
            )
            
            if results and len(results) > 0:
                h, w = self.processing_image.shape[:2]
                for box in results[0].boxes:
                    x1, y1, x2, y2 = map(int, box.xyxy[0])
                    conf = float(box.conf[0])
                    
                    # Location Filter: Only allow detections in the bottom 2/3
                    y_center = (y1 + y2) / 2
                    if y_center < h * 0.33:
                        continue
                    
                    b = self._scale_box({"x": x1, "y": y1, "w": x2-x1, "h": y2-y1})
                    
                    detections.append({
                        "label": f"Dry Seal - {int(conf*100)}%", 
                        "box": b,
                        "score": round(conf, 3),
                        "method": "yolo_v8"
                    })
        
        # Count Filter: Top 1
        if detections:
            detections.sort(key=lambda x: x['score'], reverse=True)
            detections = detections[:1]
        
        return detections

    def _verify_stamp_content_roi(self, box: Dict[str, int]) -> bool:
        """
        Verifies if a specific region contains stamp-related text using ROI OCR.
        """
        x, y, w, h = box['x'], box['y'], box['w'], box['h']
        h_img, w_img = self.preprocessed_image.shape[:2]
        
        # Add padding
        pad = int(min(w, h) * 0.1)
        x1 = max(0, x - pad)
        y1 = max(0, y - pad)
        x2 = min(w_img, x + w + pad)
        y2 = min(h_img, y + h + pad)
        
        roi = self.preprocessed_image[y1:y2, x1:x2]
        text = self._ocr_roi_text(roi)
        
        # Stricter keywords to avoid University Logo detection (which contains "UNIVERSITY", "COLLEGE")
        # User specified: "CERTIFIED TRUE COPY OF THE ORIGINAL"
        keywords = ["CERTIFIED", "TRUE COPY", "ORIGINAL", "REGISTRAR", "OFFICIAL", "VERIFIED", "SUBSCRIBED", "SWORN"]
        
        match_count = sum(1 for k in keywords if k in text)
        return match_count > 0

    def detect_ink_stamp(self, text_boxes: Optional[List[Dict[str, Any]]] = None) -> List[Dict[str, Any]]:
        """
        Detects ink stamps using the custom trained YOLO model (Class 0).
        Ignores logos (Class 2) and signatures (Class 3).
        """
        model = get_stamp_model()
        detections = []
        
        if model:
            # Predict on processing_image (color/raw resized) to match test.py
            # Using preprocessed_image might hurt performance if model was trained on color
            results = model.predict(
                source=self.processing_image,
                conf=0.25, # Match test.py confidence
                iou=0.45,
                classes=[0], # Class 0 = stamp
                augment=True,
                verbose=False
            )
            
            if results and len(results) > 0:
                h, w = self.processing_image.shape[:2]
                for box in results[0].boxes:
                    x1, y1, x2, y2 = map(int, box.xyxy[0])
                    conf = float(box.conf[0])
                    
                    # Location Filter: Only allow detections in the bottom 2/3
                    y_center = (y1 + y2) / 2
                    if y_center < h * 0.33:
                        continue
                    
                    # Verify content with OCR (ROI) - Optional boost
                    # We define a temporary box for ROI check
                    temp_box = {"x": x1, "y": y1, "w": x2-x1, "h": y2-y1}
                    has_keywords = self._verify_stamp_content_roi(temp_box)
                    
                    label = f"Stamp - {int(conf*100)}%"
                    if has_keywords:
                         label = f"Official Stamp - {int(conf*100)}%"
                    
                    # Scale box back to original coordinates
                    b = self._scale_box(temp_box)
                    
                    detections.append({
                        "label": label,
                        "box": b,
                        "score": round(conf, 3),
                        "method": "yolo_v8_stamp",
                        "ocr_verified": has_keywords
                    })
        
        # Count Filter: Top 1
        if detections:
            detections.sort(key=lambda x: x['score'], reverse=True)
            detections = detections[:1]
        
        return detections

    def extract_text(self) -> Dict[str, Any]:
        """
        Base text extraction using Tesseract.
        """
        if _easyocr_reader is not None:
            img_for_ocr = self.preprocessed_image.copy()
            result = _easyocr_reader.readtext(img_for_ocr)
            texts: List[str] = []
            boxes: List[Dict[str, Any]] = []
            raw_data: Dict[str, List[Any]] = {
                "text": [],
                "left": [],
                "top": [],
                "width": [],
                "height": [],
                "conf": [],
            }
            for item in result:
                if len(item) != 3:
                    continue
                bbox, text, conf = item
                if not text or text.strip() == "":
                    continue
                xs = [int(p[0]) for p in bbox]
                ys = [int(p[1]) for p in bbox]
                x_min = min(xs)
                y_min = min(ys)
                w = max(xs) - x_min
                h = max(ys) - y_min
                scaled_box = self._scale_box(
                    {"x": x_min, "y": y_min, "w": max(w, 1), "h": max(h, 1)}
                )
                conf_int = int(float(conf) * 100)
                texts.append(text)
                boxes.append(
                    {
                        "text": text,
                        "conf": conf_int,
                        "box": scaled_box,
                    }
                )
                raw_data["text"].append(text)
                raw_data["left"].append(x_min)
                raw_data["top"].append(y_min)
                raw_data["width"].append(max(w, 1))
                raw_data["height"].append(max(h, 1))
                raw_data["conf"].append(conf_int)
            full_text = " ".join(t for t in texts if t.strip())
            return {
                "full_text": full_text,
                "boxes": boxes,
                "raw_data": raw_data,
            }
        gray = cv2.cvtColor(self.preprocessed_image, cv2.COLOR_BGR2GRAY)
        data = pytesseract.image_to_data(gray, output_type=pytesseract.Output.DICT)
        full_text = " ".join([t for t in data["text"] if t.strip()])
        boxes = []
        for i in range(len(data["text"])):
            if int(data["conf"][i]) > 0 and data["text"][i].strip():
                b = self._scale_box(
                    {
                        "x": data["left"][i],
                        "y": data["top"][i],
                        "w": data["width"][i],
                        "h": data["height"][i],
                    }
                )
                boxes.append(
                    {
                        "text": data["text"][i],
                        "conf": data["conf"][i],
                        "box": b,
                    }
                )
        return {
            "full_text": full_text,
            "boxes": boxes,
            "raw_data": data,
        }

    def process(self, declared_data: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        """
        Main pipeline: Detect Seals -> Extract Text -> Detect Stamps (using visual + OCR)
        Returns a standardized dictionary matching the frontend's expectations.
        """
        start_time = time.time()
        logger.info(f"Starting document processing for {self.image_path}")

        seals = self.detect_dry_seal()
        logger.info(f"Dry seal detection took {time.time() - start_time:.2f}s")
        
        t0 = time.time()
        text_result = self.extract_text()
        logger.info(f"Text extraction took {time.time() - t0:.2f}s")
        
        t0 = time.time()
        # Pass text boxes to improve stamp detection
        stamps = self.detect_ink_stamp(text_result.get("boxes"))
        logger.info(f"Stamp detection took {time.time() - t0:.2f}s")
        
        _, buffer = cv2.imencode('.jpg', self.preprocessed_image)
        preview_base64 = base64.b64encode(buffer).decode('utf-8')
        overlay_base64 = self._generate_overlay(text_result.get("boxes") or [], seals, stamps)

        total_time = time.time() - start_time
        logger.info(f"Total processing time: {total_time:.2f}s")

        return {
            "document_type": "generic",
            "ocr": {
                "full_text": text_result["full_text"],
                "text_excerpt": text_result["full_text"][:200],
                "boxes": text_result["boxes"],
                "seal_boxes": seals,
                "stamp_boxes": stamps
            },
            "seal_status": "Yes" if seals else "No",
            "preview_image_base64": preview_base64,
            "overlay_image_base64": overlay_base64
        }

class FirstSemRegFormProcessor(BaseDocumentProcessor):
    def extract_text(self) -> Dict[str, Any]:
        """
        Specific extraction for 1st Semester Registration Form.
        """
        base_result = super().extract_text()
        full_text = base_result["full_text"]
        
        # Regex Extraction
        extracted = {
            "student_name": None,
            "course": None,
            "student_no": None
        }
        
        # Name: "Name : <Name>"
        name_match = re.search(r"Name\s*[:\.]\s*([A-Za-z\s\.]+)(?=\s+Student|\s+Course|$)", full_text, re.IGNORECASE)
        if name_match:
            extracted["student_name"] = name_match.group(1).strip()
            
        # Course: "Course : <Course>"
        course_match = re.search(r"Course\s*[:\.]\s*([A-Za-z\s\.]+)(?=\s+Major|\s+Year|$)", full_text, re.IGNORECASE)
        if course_match:
            extracted["course"] = course_match.group(1).strip()
            
        # Student No: "Student No : <No>"
        id_match = re.search(r"Student\s*No\.?\s*[:\.]\s*(\d+[- ]?\d+)", full_text, re.IGNORECASE)
        if id_match:
            extracted["student_no"] = id_match.group(1).strip()
            
        base_result["extracted_fields"] = extracted
        return base_result

    def process(self, declared_data: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        # Override process completely to include specific extracted fields
        start_time = time.time()
        logger.info(f"Starting 1st Sem RegForm processing for {self.image_path}")

        text_result = self.extract_text()
        logger.info(f"Text extraction took {time.time() - start_time:.2f}s")
        
        t0 = time.time()
        seals = self.detect_dry_seal()
        logger.info(f"Dry seal detection took {time.time() - t0:.2f}s")
        
        t0 = time.time()
        # Pass text boxes to improve stamp detection
        stamps = self.detect_ink_stamp(text_result.get("boxes"))
        logger.info(f"Stamp detection took {time.time() - t0:.2f}s")
        
        _, buffer = cv2.imencode('.jpg', self.preprocessed_image)
        preview_base64 = base64.b64encode(buffer).decode('utf-8')
        overlay_base64 = self._generate_overlay(text_result.get("boxes") or [], seals, stamps, show_legend=False)
        
        # Validation Logic if declared_data is provided
        validation = {}
        verdict = "FAIL"
        
        # Construct preliminary result for validation
        prelim_result = {
            "document_type": "1st_sem_regform",
            "ocr": {
                "full_text": text_result["full_text"],
                "text_excerpt": text_result["full_text"][:500],
                "boxes": text_result["boxes"],
                "seal_boxes": seals,
                "stamp_boxes": stamps,
                "extracted_fields": text_result.get("extracted_fields", {})
            },
            "seal_status": "Yes" if seals else "No",
        }
        
        if declared_data:
             try:
                 # Use the imported validator
                 validation = validate_1st_sem_regform(prelim_result, declared_data)
                 
                 # === NEW SCORING LOGIC START ===
                 # Weights
                 # Document Title: 15%
                 # Name Matched: 20%
                 # Semester Matched: 10%
                 # School Year Matched: 10%
                 # Dry Seal: 25%
                 # Stamp: 20%
                 
                 score = 0.0
                 
                 if validation.get("document_title_correct"): score += 15.0
                 if validation.get("name_matched"): score += 20.0
                 if validation.get("semester_matched"): score += 10.0
                 if validation.get("school_year_matched"): score += 10.0
                 if validation.get("dry_seal_presence"): score += 25.0
                 if validation.get("stamp_presence"): score += 20.0
                 
                 # Verdict Thresholds
                 # >= 75 -> PASS (Auto or Admin)
                 # < 75 -> FAIL (Manual or Reject - triggering retry in app)
                 
                 if score >= 75.0:
                     verdict = "PASS"
                 else:
                     verdict = "FAIL"
                     
                 validation["confidence_score"] = score
                 # === NEW SCORING LOGIC END ===

             except Exception as e:
                 logger.error(f"Error during validation logic: {e}")
                 validation = {"error": str(e)}
                 verdict = "FAIL"

        total_time = time.time() - start_time
        logger.info(f"Total processing time: {total_time:.2f}s")

        return {
            "document_type": "1st_sem_regform",
            "ocr": prelim_result["ocr"],
            "seal_status": prelim_result["seal_status"],
            "preview_image_base64": preview_base64,
            "overlay_image_base64": overlay_base64,
            "validation": validation,
            "verdict": verdict
        }

    def verify(self, declared_data: Dict[str, Any]) -> Dict[str, Any]:
        """
        Verifies extracted data against declared data.
        """
        result = self.process()
        extracted = result["ocr"].get("extracted_fields", {})
        matches = {}
        
        for k, decl in declared_data.items():
            dv = str(decl or "")
            ev = str(extracted.get(k, "") or "")
            dvn = self._normalize_name(dv)
            evn = self._normalize_name(ev)
            
            status = "missing"
            conf = 0.0
            
            if ev:
                if dvn and evn and dvn == evn:
                    status = "match"
                    conf = 0.9
                elif dv and ev:
                    status = "partial"
                    conf = 0.6
                else:
                    status = "mismatch"
                    conf = 0.2
            
            matches[k] = {
                "status": status,
                "confidence": conf,
                "explanation": "rule-parse",
                "declared_value": dv,
                "extracted_value": ev,
            }
            
        result["matches"] = matches
        result["risk"] = {
            "score": "High" if any(v.get("status") == "mismatch" for v in matches.values()) else "Low",
            "reasons": ["rule-parse"]
        }
        return result
        
    def _normalize_name(self, s: str) -> str:
        x = (s or "").strip().upper()
        x = " ".join([p for p in x.split() if p])
        return x

class SecondSemRegFormProcessor(FirstSemRegFormProcessor):
    def process(self, declared_data: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        # Override process completely to include specific extracted fields
        start_time = time.time()
        logger.info(f"Starting 2nd Sem RegForm processing for {self.image_path}")

        text_result = self.extract_text()
        logger.info(f"Text extraction took {time.time() - start_time:.2f}s")
        
        t0 = time.time()
        seals = self.detect_dry_seal()
        logger.info(f"Dry seal detection took {time.time() - t0:.2f}s")
        
        t0 = time.time()
        # Pass text boxes to improve stamp detection
        stamps = self.detect_ink_stamp(text_result.get("boxes"))
        logger.info(f"Stamp detection took {time.time() - t0:.2f}s")
        
        _, buffer = cv2.imencode('.jpg', self.preprocessed_image)
        preview_base64 = base64.b64encode(buffer).decode('utf-8')
        overlay_base64 = self._generate_overlay(text_result.get("boxes") or [], seals, stamps, show_legend=False)
        
        # Validation Logic if declared_data is provided
        validation = {}
        verdict = "FAIL"
        
        # Construct preliminary result for validation
        prelim_result = {
            "document_type": "2nd_sem_regform",
            "ocr": {
                "full_text": text_result["full_text"],
                "text_excerpt": text_result["full_text"][:500],
                "boxes": text_result["boxes"],
                "seal_boxes": seals,
                "stamp_boxes": stamps,
                "extracted_fields": text_result.get("extracted_fields", {})
            },
            "seal_status": "Yes" if seals else "No",
        }
        
        if declared_data:
             try:
                 # Use the imported validator
                 if validate_2nd_sem_regform:
                     validation = validate_2nd_sem_regform(prelim_result, declared_data)
                     
                     # === NEW SCORING LOGIC START ===
                     # Weights (Mirrored from 1st Sem)
                     # Document Title: 15%
                     # Name Matched: 20%
                     # Semester Matched: 10%
                     # School Year Matched: 10%
                     # Dry Seal: 25%
                     # Stamp: 20%
                     
                     score = 0.0
                     
                     if validation.get("document_title_correct"): score += 15.0
                     if validation.get("name_matched"): score += 20.0
                     if validation.get("semester_matched"): score += 10.0
                     if validation.get("school_year_matched"): score += 10.0
                     if validation.get("dry_seal_presence"): score += 25.0
                     if validation.get("stamp_presence"): score += 20.0
                     
                     # Verdict Thresholds
                     # >= 75 -> PASS (Auto or Admin)
                     # < 75 -> FAIL (Manual or Reject - triggering retry in app)
                     
                     if score >= 75.0:
                         verdict = "PASS"
                     else:
                         verdict = "FAIL"
                         
                     validation["confidence_score"] = score
                     # === NEW SCORING LOGIC END ===
                 else:
                     logger.warning("2nd sem validator not loaded")
             except Exception as e:
                 logger.error(f"Error during validation logic: {e}")
                 validation = {"error": str(e)}
                 verdict = "FAIL"

        total_time = time.time() - start_time
        logger.info(f"Total processing time: {total_time:.2f}s")

        return {
            "document_type": "2nd_sem_regform",
            "ocr": prelim_result["ocr"],
            "seal_status": prelim_result["seal_status"],
            "preview_image_base64": preview_base64,
            "overlay_image_base64": overlay_base64,
            "validation": validation,
            "verdict": verdict
        }

class FirstSemCOGProcessor(BaseDocumentProcessor):
    def extract_text(self) -> Dict[str, Any]:
        """
        Specific extraction for 1st Semester Certificate of Grades.
        """
        base_result = super().extract_text()
        full_text = base_result["full_text"]
        
        # Regex Extraction for COG
        extracted = {
            "student_name": None,
            "course": None,
            "student_no": None
        }
        
        # Name: "Name : <Name>" or "Student Name : <Name>"
        name_match = re.search(r"(?:Name|Student\s*Name|Name\s*of\s*Student)\s*[:\.]\s*([A-Za-z\s\.]+)(?=\s+Student|\s+Course|\s+ID|\s+Degree|$)", full_text, re.IGNORECASE)
        if name_match:
            extracted["student_name"] = name_match.group(1).strip()
            
        # Course: "Course : <Course>" or "Program : <Program>"
        course_match = re.search(r"(?:Course|Program|Degree)\s*[:\.]\s*([A-Za-z\s\.]+)(?=\s+Major|\s+Year|\s+Sem|$)", full_text, re.IGNORECASE)
        if course_match:
            extracted["course"] = course_match.group(1).strip()
            
        # Student No: "Student No : <No>" or "ID No : <No>"
        id_match = re.search(r"(?:Student\s*No\.?|ID\s*No\.?|Student\s*Number|USN)\s*[:\.]\s*(\d+[- ]?\d+)", full_text, re.IGNORECASE)
        if id_match:
            extracted["student_no"] = id_match.group(1).strip()
            
        base_result["extracted_fields"] = extracted
        return base_result

    def _verify_stamp_content_roi(self, box: Dict[str, int]) -> bool:
        """
        Custom stamp verification for COG which might have different keywords or layout.
        """
        x, y, w, h = box['x'], box['y'], box['w'], box['h']
        h_img, w_img = self.preprocessed_image.shape[:2]
        
        # Add padding
        pad = int(min(w, h) * 0.1)
        x1 = max(0, x - pad)
        y1 = max(0, y - pad)
        x2 = min(w_img, x + w + pad)
        y2 = min(h_img, y + h + pad)
        
        roi = self.preprocessed_image[y1:y2, x1:x2]
        text = self._ocr_roi_text(roi)
        
        # Keywords specific to COG + Generic
        keywords = [
            "CERTIFIED", "TRUE COPY", "ORIGINAL", "REGISTRAR", "OFFICIAL", 
            "VERIFIED", "SUBSCRIBED", "SWORN", "LSPU", "GRADES", "RECORD", "CAMPUS"
        ]
        
        match_count = sum(1 for k in keywords if k in text)
        return match_count > 0

    def process(self, declared_data: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        start_time = time.time()
        logger.info(f"Starting 1st Sem COG processing for {self.image_path}")

        text_result = self.extract_text()
        logger.info(f"Text extraction took {time.time() - start_time:.2f}s")
        
        t0 = time.time()
        seals = self.detect_dry_seal()
        logger.info(f"Dry seal detection took {time.time() - t0:.2f}s")
        
        t0 = time.time()
        # Pass text boxes to improve stamp detection
        stamps = self.detect_ink_stamp(text_result.get("boxes"))
        logger.info(f"Stamp detection took {time.time() - t0:.2f}s")
        
        _, buffer = cv2.imencode('.jpg', self.preprocessed_image)
        preview_base64 = base64.b64encode(buffer).decode('utf-8')
        overlay_base64 = self._generate_overlay(text_result.get("boxes") or [], seals, stamps, show_legend=False)
        
        # Validation Logic if declared_data is provided
        validation = {}
        verdict = "FAIL"
        
        # Construct preliminary result for validation
        prelim_result = {
            "document_type": "1st_sem_cog",
            "ocr": {
                "full_text": text_result["full_text"],
                "text_excerpt": text_result["full_text"][:500],
                "boxes": text_result["boxes"],
                "seal_boxes": seals,
                "stamp_boxes": stamps,
                "extracted_fields": text_result.get("extracted_fields", {})
            },
            "seal_status": "Yes" if seals else "No",
        }
        
        if declared_data:
             try:
                 # Use the imported validator
                 if validate_1st_sem_cog:
                     validation = validate_1st_sem_cog(prelim_result, declared_data)
                     
                     # Verdict Logic based on Confidence Score (Consistent with 2nd Sem RegForm)
                     # Score is calculated in validator.py
                     score = validation.get('confidence_score', 0.0)
                     
                     # Verdict Thresholds
                     # >= 75 -> PASS (Auto or Admin)
                     # < 75 -> FAIL (Manual or Reject)
                     
                     if score >= 75.0:
                         verdict = "PASS"
                     else:
                         verdict = "FAIL"
                 else:
                     logger.warning("1st sem cog validator not loaded")
             except Exception as e:
                 logger.error(f"Error during validation logic: {e}")
                 validation = {"error": str(e)}
                 verdict = "FAIL"

        total_time = time.time() - start_time
        logger.info(f"Total processing time: {total_time:.2f}s")

        return {
            "document_type": "1st_sem_cog",
            "ocr": prelim_result["ocr"],
            "seal_status": prelim_result["seal_status"],
            "preview_image_base64": preview_base64,
            "overlay_image_base64": overlay_base64,
            "validation": validation,
            "verdict": verdict
        }

    def verify(self, declared_data: Dict[str, Any]) -> Dict[str, Any]:
        """
        Verifies extracted data against declared data.
        """
        result = self.process()
        extracted = result["ocr"].get("extracted_fields", {})
        matches = {}
        
        for k, decl in declared_data.items():
            dv = str(decl or "")
            ev = str(extracted.get(k, "") or "")
            dvn = self._normalize_name(dv)
            evn = self._normalize_name(ev)
            
            status = "missing"
            conf = 0.0
            
            if ev:
                if dvn and evn and dvn == evn:
                    status = "match"
                    conf = 0.9
                elif dv and ev:
                    status = "partial"
                    conf = 0.6
                else:
                    status = "mismatch"
                    conf = 0.2
            
            matches[k] = {
                "status": status,
                "confidence": conf,
                "explanation": "rule-parse",
                "declared_value": dv,
                "extracted_value": ev,
            }
            
        result["matches"] = matches
        result["risk"] = {
            "score": "High" if any(v.get("status") == "mismatch" for v in matches.values()) else "Low",
            "reasons": ["rule-parse"]
        }
        return result

class BirthCertificateProcessor(BaseDocumentProcessor):
    def extract_text(self) -> Dict[str, Any]:
        """
        Specific extraction for Birth Certificate.
        """
        base_result = super().extract_text()
        full_text = base_result["full_text"]
        
        extracted = {}
        patterns = {
            "fullName": r"(?:CHILD'?S NAME|NAME OF CHILD|NAME)\s*[:\-]?\s*([A-Z][A-Z\s\.]+)",
            "birthDate": r"(?:DATE OF BIRTH|BIRTH DATE)\s*[:\-]?\s*([0-9]{1,2}[-/][0-9]{1,2}[-/][0-9]{2,4}|[A-Za-z]{3,9}\s+[0-9]{1,2},\s*[0-9]{4})",
            "sex": r"(?:SEX|GENDER)\s*[:\-]?\s*(MALE|FEMALE|M|F)",
            "birthPlace": r"(?:PLACE OF BIRTH|BIRTHPLACE)\s*[:\-]?\s*([A-Z][A-Z\s\.,-]+)",
            "motherName": r"(?:NAME OF MOTHER|MOTHER'?S NAME)\s*[:\-]?\s*([A-Z][A-Z\s\.]+)",
            "fatherName": r"(?:NAME OF FATHER|FATHER'?S NAME)\s*[:\-]?\s*([A-Z][A-Z\s\.]+)",
            "registryNo": r"(?:REGISTRY\s*(?:NO\.?|NUMBER))\s*[:\-]?\s*([A-Z0-9\-]+)",
        }
        
        for k, pat in patterns.items():
            m = re.search(pat, full_text, re.IGNORECASE)
            if m:
                extracted[k] = m.group(1).strip()
                
        base_result["extracted_fields"] = extracted
        return base_result

    def _detect_signature(self) -> List[Dict[str, Any]]:
        """
        Detects signature regions.
        """
        boxes = []
        try:
            h, w = self.original_image.shape[:2]
            y0 = int(h * 0.60)
            x0 = int(w * 0.50)
            roi = self.original_image[y0:h, x0:w]
            gray = cv2.cvtColor(roi, cv2.COLOR_BGR2GRAY)
            bw = cv2.threshold(gray, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)[1]
            inv = 255 - bw
            kernel = cv2.getStructuringElement(cv2.MORPH_RECT, (3, 3))
            dil = cv2.dilate(inv, kernel, iterations=1)
            cnts, _ = cv2.findContours(dil, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
            candidates = []
            for c in cnts:
                x, y, w2, h2 = cv2.boundingRect(c)
                area = w2 * h2
                if area < int((w * h) * 0.001) or area > int((w * h) * 0.05):
                    continue
                aspect = w2 / float(max(h2, 1))
                if aspect < 4.0:
                    continue
                peri = cv2.arcLength(c, True)
                irreg = peri / float(max(area, 1))
                if irreg < 0.04:
                    continue
                candidates.append((x, y, w2, h2, area))
            candidates.sort(key=lambda t: t[4], reverse=True)
            for (x, y, w2, h2, _) in candidates[:2]:
                boxes.append({"box": {"x": x + x0, "y": y + y0, "w": w2, "h": h2}, "label": "SIGNATURE"})
        except Exception:
            pass
        return boxes

    def _detect_barcode(self, tess_data: Dict[str, Any]) -> List[Dict[str, Any]]:
        """
        Detects barcode regions using OCR text hints.
        """
        try:
            texts = [str(t or "").strip() for t in tess_data.get("text", [])]
            lefts = tess_data.get("left", []) or []
            tops = tess_data.get("top", []) or []
            widths = tess_data.get("width", []) or []
            heights = tess_data.get("height", []) or []
            rects = []
            
            img_h, img_w = self.original_image.shape[:2]

            for i, t in enumerate(texts):
                if not t:
                    continue
                if re.search(r"(BEST\s+POSSIBLE\s+IMAGE)|([A-Z0-9\-]{10,})", t, re.IGNORECASE):
                    x = int(lefts[i]) if i < len(lefts) else 0
                    y = int(tops[i]) if i < len(tops) else 0
                    w = int(widths[i]) if i < len(widths) else 0
                    h = int(heights[i]) if i < len(heights) else 0
                    if w > 0 and h > 0:
                        rects.append((x, y, w, h))
            if not rects:
                return []
            
            min_x = min(r[0] for r in rects)
            min_y = min(r[1] for r in rects)
            max_x = max(r[0] + r[2] for r in rects)
            max_y = max(r[1] + r[3] for r in rects)
            pad = int(max(img_w, img_h) * 0.01)
            min_x = max(0, min_x - pad)
            min_y = max(0, min_y - pad)
            max_x = min(img_w, max_x + pad)
            max_y = min(img_h, max_y + pad)
            return [{"label": "BARCODE", "box": {"x": min_x, "y": min_y, "w": max_x - min_x, "h": max_y - min_y}}]
        except Exception:
            return []

    def _normalize_name(self, s: str) -> str:
        x = (s or "").strip().upper()
        x = " ".join([p for p in x.split() if p])
        return x

    def verify(self, declared_data: Dict[str, Any]) -> Dict[str, Any]:
        """
        Verifies extracted data against declared data.
        """
        result = self.process()
        extracted = result["ocr"].get("extracted_fields", {})
        matches = {}
        
        for k, decl in declared_data.items():
            dv = str(decl or "")
            ev = str(extracted.get(k, "") or "")
            dvn = self._normalize_name(dv)
            evn = self._normalize_name(ev)
            
            status = "missing"
            conf = 0.0
            
            if ev:
                if dvn and evn and dvn == evn:
                    status = "match"
                    conf = 0.9
                elif dv and ev:
                    status = "partial"
                    conf = 0.6
                else:
                    status = "mismatch"
                    conf = 0.2
            
            matches[k] = {
                "status": status,
                "confidence": conf,
                "explanation": "rule-parse",
                "declared_value": dv,
                "extracted_value": ev,
            }
            
        result["matches"] = matches
        result["risk"] = {
            "score": "High" if any(v.get("status") == "mismatch" for v in matches.values()) else "Low",
            "reasons": ["rule-parse"]
        }
        return result

class BrgyIndigencyProcessor(BaseDocumentProcessor):
    def extract_text(self) -> Dict[str, Any]:
        """
        Specific extraction for Barangay Indigency.
        """
        base_result = super().extract_text()
        full_text = base_result["full_text"]
        
        extracted = {
            "applicant_name": None,
            "purpose": None
        }
        
        # Name patterns - more restrictive to avoid capturing extra metadata
        # Pattern 1: Filipino standard "PAGPAPATUNAY NA SI [NAME] ..."
        name_match = re.search(r"(?:PAGPAPATUNAY|PINATUTUNAYAN)\s+NA\s+SI\s+([A-Z\s\.\-]+?)(?:\s+AY|\s+NANINIRAHAN|\s+NA\s+NANINIRAHAN|,|\bSINGLE\b|\bMARRIED\b|\bWIDOW\b|\bLEGAL\b|$)", full_text, re.IGNORECASE)
        if name_match:
            extracted["applicant_name"] = name_match.group(1).strip()
        else:
            # Pattern 2: English standard "CERTIFY THAT [NAME] ..."
            name_match = re.search(r"CERTIFY\s+THAT\s+([A-Z\s\.\-]+?)(?:\s+IS\s+A\s+RESIDENT|,|\bSINGLE\b|\bMARRIED\b|\bWIDOW\b|\bLEGAL\b|$)", full_text, re.IGNORECASE)
            if name_match:
                extracted["applicant_name"] = name_match.group(1).strip()
            else:
                # Pattern 3: Fallback for "Name: [NAME]"
                name_match = re.search(r"NAME\s*[:\.]\s*([A-Z\s\.\-]+?)(?:\s+AGE|\s+SEX|\s+ADDRESS|,|\bSINGLE\b|\bMARRIED\b|\bWIDOW\b|\bLEGAL\b|$)", full_text, re.IGNORECASE)
                if name_match:
                    extracted["applicant_name"] = name_match.group(1).strip()
            
        # Clean up the name - if it's too long or contains multiple lines, it's likely a mis-match
        if extracted["applicant_name"]:
            # Remove any trailing titles or status words that might have been caught
            status_words = [
                "SINGLE", "MARRIED", "WIDOW", "WIDOWER", "LEGAL AGE", "FILIPINO", 
                "NANINIRAHAN", "PINATUTUNAYAN", "PAGPAPATUNAY", "BARANGAY"
            ]
            name = extracted["applicant_name"]
            for word in status_words:
                name = re.sub(rf"\b{word}\b.*", "", name, flags=re.IGNORECASE).strip()
            extracted["applicant_name"] = name.strip(",. ")

        # Purpose patterns
        purpose_match = re.search(r"(?:Purpose|issued\s+upon\s+request\s+of\s+the\s+interested\s+party\s+for|issued\s+for\s+the\s+purpose\s+of)\s*[:\.]?\s*([A-Za-z\s\.]+)", full_text, re.IGNORECASE)
        if purpose_match:
            extracted["purpose"] = purpose_match.group(1).strip()
        else:
            purpose_match = re.search(r"(?:SA\s+KAHILINGAN\s+NI|UPANG)\s+([A-Za-z\s\.]+)", full_text, re.IGNORECASE)
            if purpose_match:
                extracted["purpose"] = purpose_match.group(1).strip()
            
        base_result["extracted_fields"] = extracted
        return base_result

    def process(self, declared_data: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        start_time = time.time()
        logger.info(f"Starting Brgy Indigency processing for {self.image_path}")

        text_result = self.extract_text()
        logger.info(f"Text extraction took {time.time() - start_time:.2f}s")
        
        t0 = time.time()
        seals = self.detect_dry_seal()
        logger.info(f"Dry seal detection took {time.time() - t0:.2f}s")
        
        # Skip stamp detection as per user requirement ("doesnt have stamp presence")
        # But we pass empty list to keep structure consistent
        stamps = []
        
        _, buffer = cv2.imencode('.jpg', self.preprocessed_image)
        preview_base64 = base64.b64encode(buffer).decode('utf-8')
        overlay_base64 = self._generate_overlay(text_result.get("boxes") or [], seals, stamps, show_legend=False)
        
        # Validation Logic if declared_data is provided
        validation = {}
        verdict = "FAIL"
        
        # Construct preliminary result for validation
        prelim_result = {
            "document_type": "brgy_indigency",
            "ocr": {
                "full_text": text_result["full_text"],
                "text_excerpt": text_result["full_text"][:500],
                "boxes": text_result["boxes"],
                "seal_boxes": seals,
                "stamp_boxes": stamps,
                "extracted_fields": text_result.get("extracted_fields", {})
            },
            "seal_status": "Yes" if seals else "No",
        }
        
        if declared_data:
             try:
                 # Use the imported validator
                 if validate_brgy_indigency:
                     validation = validate_brgy_indigency(prelim_result, declared_data)
                     
                     # === BRGY INDIGENCY SCORING LOGIC ===
                     # Weights (total 100%):
                     # - Document Title Matched: 20%
                     # - Name Matched: 25%
                     # - Barangay Matched: 15%
                     # - Purpose Matched: 15%
                     # - Barangay Dry Seal Presence: 25%
                     
                     score = 0.0
                     
                     if validation.get("document_title_correct"): score += 20.0
                     if validation.get("name_matched"): score += 25.0
                     if validation.get("barangay_matched"): score += 15.0
                     if validation.get("purpose_matched"): score += 15.0
                     if validation.get("dry_seal_presence"): score += 25.0
                     
                     # Verdict Thresholds
                     # >= 75 -> PASS (Auto or Admin)
                     # < 75 -> FAIL (Manual or Reject - triggering retry in app)
                     
                     if score >= 75.0:
                         verdict = "PASS"
                     else:
                         verdict = "FAIL"
                         
                     validation["confidence_score"] = score
                 else:
                     logger.warning("Brgy indigency validator not loaded")
             except Exception as e:
                 logger.error(f"Error during validation logic: {e}")
                 validation = {"error": str(e)}
                 verdict = "FAIL"

        total_time = time.time() - start_time
        logger.info(f"Total processing time: {total_time:.2f}s")

        return {
            "document_type": "brgy_indigency",
            "ocr": prelim_result["ocr"],
            "seal_status": prelim_result["seal_status"],
            "preview_image_base64": preview_base64,
            "overlay_image_base64": overlay_base64,
            "validation": validation,
            "verdict": verdict
        }

    def verify(self, declared_data: Dict[str, Any]) -> Dict[str, Any]:
        """
        Verifies extracted data against declared data.
        """
        result = self.process()
        extracted = result["ocr"].get("extracted_fields", {})
        matches = {}
        
        for k, decl in declared_data.items():
            dv = str(decl or "")
            ev = str(extracted.get(k, "") or "")
            dvn = self._normalize_name(dv)
            evn = self._normalize_name(ev)
            
            status = "missing"
            conf = 0.0
            
            if ev:
                if dvn and evn and dvn == evn:
                    status = "match"
                    conf = 0.9
                elif dv and ev:
                    status = "partial"
                    conf = 0.6
                else:
                    status = "mismatch"
                    conf = 0.2
            
            matches[k] = {
                "status": status,
                "confidence": conf,
                "explanation": "rule-parse",
                "declared_value": dv,
                "extracted_value": ev,
            }
            
        result["matches"] = matches
        result["risk"] = {
            "score": "High" if any(v.get("status") == "mismatch" for v in matches.values()) else "Low",
            "reasons": ["rule-parse"]
        }
        return result
