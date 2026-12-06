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

def validate_1st_sem_regform(extracted_data: Dict[str, Any], user_info: Dict[str, str]) -> Dict[str, Any]:
    """
    Validates the 1st Sem Registration Form based on extracted data and user info.
    
    extracted_data: Result from FirstSemRegFormProcessor.process()
    user_info: Dict with keys 'first_name', 'middle_name', 'last_name'
    """
    
    ocr_data = extracted_data.get('ocr', {})
    full_text = (ocr_data.get('full_text') or '').upper()
    extracted_fields = ocr_data.get('extracted_fields', {})
    extracted_name = (extracted_fields.get('student_name') or '').upper()
    
    checks = {
        "document_title_correct": False,
        "name_matched": False,
        "semester_matched": False,
        "school_year_matched": False,
        "dry_seal_presence": False,
        "stamp_presence": False
    }
    
    # 1. Document Title Correct
    # "CERTIFICATE OF REGISTRATION" in uppercase, lower case or both
    if "CERTIFICATE OF REGISTRATION" in full_text:
        checks["document_title_correct"] = True
        
    # 2. Name Matched
    user_first = (user_info.get('first_name') or '').strip()
    user_middle = (user_info.get('middle_name') or '').strip()
    user_last = (user_info.get('last_name') or '').strip()
    
    logger.info(f"DEBUG: Validating Name for 1st Sem RegForm")
    logger.info(f"DEBUG: User Info: First='{user_first}', Middle='{user_middle}', Last='{user_last}'")
    logger.info(f"DEBUG: Extracted Name Field: '{extracted_name}'")
    logger.info(f"DEBUG: Full Text Sample (first 500 chars): {full_text[:500]}")
    
    name_matched = False
    
    # Try matching against extracted specific field first
    if extracted_name:
        name_matched = match_name(extracted_name, user_first, user_last, user_middle)
        logger.info(f"DEBUG: Match against extracted_name: {name_matched}")
        
    # If not matched yet (or no extracted name), try full text
    if not name_matched and full_text:
        name_matched = match_name(full_text, user_first, user_last, user_middle)
        logger.info(f"DEBUG: Match against full_text: {name_matched}")
        
    checks["name_matched"] = name_matched

    # 3. Semester Match
    # "1st Semester", "First Semester", "First (1st) Semester"
    semester_patterns = [
        r"1ST\s+SEMESTER",
        r"FIRST\s+SEMESTER",
        r"FIRST\s*\(1ST\)\s*SEMESTER",
        r"FIRST\s*\(I?ST\)\s*SEMESTER",  # Handle (IST) typo
        r"1\s*ST\s+SEMESTER"             # Handle 1 ST typo
    ]
    
    for pattern in semester_patterns:
        if re.search(pattern, full_text):
            checks["semester_matched"] = True
            break
            
    # 4. School Year Match 
    # Patterns: 2023-2024, 2023 - 2024, A.Y. 2023-2024, SY 2023-2024 
    expected_sy = user_info.get("expected_school_year") 
    
    if expected_sy: 
        # Expected format "YYYY-YYYY" e.g. "2024-2025" 
        parts = expected_sy.split('-') 
        if len(parts) == 2: 
            y1, y2 = parts 
            # Pattern: (A.Y.|S.Y.)? \s* y1 \s* [-–] \s* y2 
            sy_pattern = rf"(?:A\.?Y\.?|S\.?Y\.?)?\s*{re.escape(y1)}\s*[-–]\s*{re.escape(y2)}" 
            
            logger.info(f"DEBUG: Validating School Year against expected: {expected_sy}") 
            if re.search(sy_pattern, full_text): 
                checks["school_year_matched"] = True 
            else: 
                logger.info(f"DEBUG: School Year Mismatch. Expected: {expected_sy}") 
        else: 
            # Fallback if format is weird 
            sy_pattern = r"(?:A\.?Y\.?|S\.?Y\.?)?\s*20\d{2}\s*[-–]\s*20\d{2}" 
            if re.search(sy_pattern, full_text): 
                checks["school_year_matched"] = True 
    else: 
        # Generic fallback 
        sy_pattern = r"(?:A\.?Y\.?|S\.?Y\.?)?\s*20\d{2}\s*[-–]\s*20\d{2}" 
        if re.search(sy_pattern, full_text): 
            checks["school_year_matched"] = True

    # 5. Dry Seal Presence
    if extracted_data.get('seal_status') == 'Yes' or ocr_data.get('seal_boxes'):
        checks["dry_seal_presence"] = True
        
    # 6. Stamp Presence
    # Stamp boxes might be in ocr['stamp_boxes']
    stamp_boxes = ocr_data.get('stamp_boxes', [])
    if stamp_boxes:
        checks["stamp_presence"] = True

    # --- Extracted Data for Feedback ---
    extracted_values = {
        "semester": None,
        "school_year": None,
        "student_name": extracted_name if extracted_name else None
    }
    
    # Semester Extraction
    if checks["semester_matched"]:
        extracted_values["semester"] = "1st Semester"
    else:
        # Try to identify what it is
        if re.search(r"2ND\s+SEMESTER|SECOND\s+SEMESTER|SECOND\s*\(2ND\)\s*SEMESTER", full_text):
             extracted_values["semester"] = "2nd Semester"
        elif re.search(r"SUMMER|MID\s*YEAR", full_text):
             extracted_values["semester"] = "Summer"
        else:
            # Fallback: Find "SEMESTER" and extract surrounding context (e.g., 5 words before)
            sem_context_match = re.search(r"((?:\S+\s+){0,5}SEMESTER(?:\s+\S+){0,2})", full_text)
            if sem_context_match:
                extracted_values["semester"] = sem_context_match.group(1).strip()

    # Name Extraction Fallback
    if not extracted_values["student_name"]:
        # Try to find the line containing "Name" if structured extraction failed
        # Restrict match length to avoid capturing huge blocks of text
        name_line_match = re.search(r"((?:NAME|STUDENT)\s*[:\.]?\s*(?:\S+\s+){0,5})", full_text)
        if name_line_match:
             extracted_values["student_name"] = name_line_match.group(1).strip()
    
    # School Year Extraction
    # Find all SY patterns
    sy_matches = re.findall(r"(?:A\.?Y\.?|S\.?Y\.?)?\s*20\d{2}\s*[-–]\s*20\d{2}", full_text)
    if sy_matches:
        # Clean up the match
        extracted_values["school_year"] = sy_matches[0].strip()
    else:
        # Fallback: Find any line with "202" (likely current decade)
        sy_line_match = re.search(r".*202\d.*", full_text)
        if sy_line_match:
             extracted_values["school_year"] = sy_line_match.group(0).strip()
        
    checks["extracted_data"] = extracted_values
    
    return checks
