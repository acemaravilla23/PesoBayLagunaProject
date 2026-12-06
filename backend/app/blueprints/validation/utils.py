import re
from typing import Optional
import unicodedata

def normalize_text(text: str) -> str:
    """Removes extra whitespace and converts to uppercase."""
    if not text:
        return ""
    normalized = unicodedata.normalize("NFKD", str(text))
    normalized = "".join(ch for ch in normalized if not unicodedata.combining(ch))
    normalized = " ".join(normalized.strip().split())
    normalized = normalized.upper()
    normalized = re.sub(r"([A-Z])II([A-Z])", r"\1N\2", normalized)
    return normalized

def match_name(
    target_text: str, 
    first_name: str, 
    last_name: str, 
    middle_name: Optional[str] = None
) -> bool:
    """
    Checks if the name matches the target text in various formats.
    
    Supported formats:
    1. First Last (e.g., Eric John Feliciano)
    2. First Middle Last (e.g., Eric John Perez Feliciano)
    3. First M. Last (e.g., Eric John P. Feliciano)
    4. First M Last (e.g., Eric John P Feliciano)
    """
    if not target_text or not first_name or not last_name:
        return False
        
    target = normalize_text(target_text)
    first = normalize_text(first_name)
    last = normalize_text(last_name)
    _ = middle_name
    
    def _name_tokens(name: str) -> list[str]:
        return [t for t in re.split(r"\s+", name.strip()) if t]

    first_tokens = _name_tokens(first)
    last_tokens = _name_tokens(last)
    if not first_tokens or not last_tokens:
        return False

    token_sep = r"(?:\s+|[,\.\-]+)"
    first_pat = token_sep.join(re.escape(t) for t in first_tokens)
    last_pat = token_sep.join(re.escape(t) for t in last_tokens)

    in_between = r"(?:\s+(?:[A-Z0-9]{1,25}\.?)){0,6}"

    patterns = [
        rf"\b{first_pat}{in_between}\s+{last_pat}\b",
        rf"\b{last_pat}\s*,\s*{first_pat}{in_between}\b",
        rf"\b{last_pat}\s+{first_pat}{in_between}\b",
    ]
    
    # Compile regex with ignore case
    combined_pattern = "|".join(patterns)
    
    if re.search(combined_pattern, target, re.IGNORECASE):
        return True

    target_words = set(re.findall(r"[A-Z0-9]+", target))
    return all(t in target_words for t in first_tokens) and all(t in target_words for t in last_tokens)
