from typing import Dict, Any, List, Optional
import re
import sys
import os
import logging

# Configure logger
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

# Add parent directory to path to import utils
current_dir = os.path.dirname(os.path.abspath(__file__))
parent_dir = os.path.dirname(current_dir)
sys.path.append(parent_dir)

try:
    from utils import match_name
except ImportError:
    # Fallback if relative import fails (e.g. running directly)
    def normalize_text(text: str) -> str:
        if not text: return ""
        import unicodedata
        normalized = unicodedata.normalize("NFKD", str(text))
        normalized = "".join(ch for ch in normalized if not unicodedata.combining(ch))
        normalized = " ".join(normalized.strip().split()).upper()
        normalized = re.sub(r"([A-Z])II([A-Z])", r"\1N\2", normalized)
        return normalized

    def match_name(target_text: str, first_name: str, last_name: str, middle_name: Optional[str] = None) -> bool:
        if not target_text or not first_name or not last_name: return False
        target = normalize_text(target_text)
        first = normalize_text(first_name)
        last = normalize_text(last_name)
        _ = middle_name
        first_esc = re.escape(first)
        last_esc = re.escape(last)
        patterns = [
            rf"\b{first_esc}(?:\s+(?:[A-Z]{{1,20}}\.?)){{0,2}}\s+{last_esc}\b",
            rf"\b{last_esc}\s*,\s*{first_esc}(?:\s+(?:[A-Z]{{1,20}}\.?)){{0,2}}\b",
        ]
        combined_pattern = "|".join(patterns)
        return bool(re.search(combined_pattern, target, re.IGNORECASE))

def validate_brgy_indigency(extracted_data: Dict[str, Any], user_info: Dict[str, str]) -> Dict[str, Any]:
    """
    Validates the Barangay Indigency based on extracted data and user info.
    
    extracted_data: Result from BrgyIndigencyProcessor.process()
    user_info: Dict with keys:
        'first_name', 'middle_name', 'last_name', 'barangay' (optional)
    """
    
    ocr_data = extracted_data.get('ocr', {})
    full_text = (ocr_data.get('full_text') or '').upper()
    full_text_norm = re.sub(r"\s+", " ", full_text).strip()
    extracted_fields = ocr_data.get('extracted_fields', {})
    extracted_name = (extracted_fields.get('applicant_name') or '').upper()
    extracted_purpose = (extracted_fields.get('purpose') or '').upper()
    
    checks = {
        "document_title_correct": False,
        "name_matched": False,
        "barangay_matched": False,
        "municipality_matched": False,
        "province_matched": False,
        "purpose_matched": False,
        "dry_seal_presence": False,
    }
    
    # 1. Document Title Matched
    title_patterns = [
        "BARANGAY CERTIFICATE OF INDIGENCY",
        "CERTIFICATE OF INDIGENCY",
        "BARANGAY INDIGENCY",
        "INDIGENCY",
        "PAGPAPATUNAY",
    ]
    
    # Check if any of the titles are in the full text
    has_title = any(p in full_text for p in title_patterns)
    
    # Also support "PINATUTUNAYAN" as a variant of "PAGPAPATUNAY"
    if not has_title:
        if "PINATUTUNAYAN" in full_text:
            has_title = True

    checks["document_title_correct"] = has_title
        
    # 2. Name Matched
    user_first = (user_info.get('first_name') or '').strip()
    user_middle = (user_info.get('middle_name') or '').strip()
    user_last = (user_info.get('last_name') or '').strip()
    
    logger.info("DEBUG: Validating Name for Brgy Indigency")
    logger.info(f"DEBUG: User Info: First='{user_first}', Middle='{user_middle}', Last='{user_last}'")
    logger.info(f"DEBUG: User Barangay: '{user_info.get('barangay', '').strip()}'")
    logger.info(f"DEBUG: Extracted Name Field: '{extracted_name}'")
    logger.info(f"DEBUG: Extracted Purpose Field: '{extracted_purpose}'")
    
    name_matched = False
    
    if extracted_name:
        name_matched = match_name(extracted_name, user_first, user_last, user_middle)
        
    if not name_matched and full_text:
        name_matched = match_name(full_text, user_first, user_last, user_middle)
        
    checks["name_matched"] = name_matched

    # 3. Location Matched - match barangay
    expected_barangay = (user_info.get("barangay") or "").strip().upper()
    logger.info(f"DEBUG: Expected Barangay (raw): '{expected_barangay}'")
    if expected_barangay and full_text_norm:
        core = re.sub(r"\b(BRGY\.?|BARANGAY)\b", "", expected_barangay).strip()
        candidates = [expected_barangay]
        if core and core not in candidates:
            candidates.append(core)

        for cand in candidates:
            cand_norm = re.sub(r"\s+", " ", cand).strip()
            if not cand_norm:
                continue

            tokens = [t for t in re.split(r"\s+", cand_norm) if t]
            token_pattern = r"\b" + r"\s+".join(re.escape(t) for t in tokens) + r"\b"

            barangay_patterns = [
                token_pattern,
                rf"\bBRGY\.?\s+{token_pattern}",
                rf"\bBARANGAY(?:\s+NG)?\s+{token_pattern}",
            ]

            for pattern in barangay_patterns:
                if re.search(pattern, full_text, re.IGNORECASE) or re.search(pattern, full_text_norm, re.IGNORECASE):
                    logger.info(f"DEBUG: Barangay match found with candidate '{cand_norm}' using pattern '{pattern}'")
                    checks["barangay_matched"] = True
                    break

            if checks["barangay_matched"]:
                break

    # Prepare extracted data for UI feedback
    extracted_values = {
        "applicant_name": extracted_name,
        "barangay": expected_barangay if checks["barangay_matched"] else None,
        "purpose": extracted_purpose
    }

    # Name Fallback
    if not extracted_values["applicant_name"]:
        # Try to find the line containing "Name" if structured extraction failed
        name_line_match = re.search(r"((?:NAME|APPLICANT)\s*[:\.]?\s*(?:\S+\s+){0,5})", full_text)
        if name_line_match:
             extracted_values["applicant_name" ] = name_line_match.group(1).strip()

    # Barangay Extraction/Fallback
    if not checks["barangay_matched"]:
        # Try to find "Barangay X" pattern, limit length to avoid full text capture
        brgy_match = re.search(r"((?:BRGY\.?|BARANGAY)\s+(?:\S+\s+){0,3}\S+)", full_text_norm)
        if brgy_match:
            extracted_values["barangay"] = brgy_match.group(1).strip()
    
    # Purpose Fallback
    # User: "SPES Renewal, SPES Application, etc" (case-insensitive, keyword-based)
    purpose_keywords = [
        "SPES RENEWAL",
        "SPES APPLICATION",
        "SPECIAL PROGRAM FOR EMPLOYMENT OF STUDENTS",
        "SPES",
        "SCHOLARSHIP",
        "EMPLOYMENT",
        "SUMMER JOB",
        "STUDENT",
    ]
    
    if extracted_purpose:
        for keyword in purpose_keywords:
            if keyword in extracted_purpose:
                checks["purpose_matched"] = True
                break
    
    if not checks["purpose_matched"]:
        for keyword in purpose_keywords:
            if keyword in full_text:
                checks["purpose_matched"] = True
                break

    if not extracted_values["purpose"]:
        # Try to find lines with purpose keywords
        for keyword in purpose_keywords:
            if keyword in full_text:
                # Find the keyword and surrounding context
                line_match = re.search(rf"((?:\S+\s+){{0,5}}{re.escape(keyword)}(?:\s+\S+){{0,5}})", full_text)
                if line_match:
                    extracted_values["purpose"] = line_match.group(1).strip()
                    break

    # 5. Barangay Dry Seal Presence (25% weight in scoring)
    seal_status = extracted_data.get("seal_status")
    seal_boxes = ocr_data.get("seal_boxes") or []
    if seal_status == "Yes" or seal_boxes:
        checks["dry_seal_presence"] = True

    checks["extracted_data"] = extracted_values
        
    return checks
