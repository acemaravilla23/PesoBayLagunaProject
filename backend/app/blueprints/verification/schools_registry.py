from __future__ import annotations

from typing import Any, Dict, List, Optional, Tuple

import re
import unicodedata

try:
    from .schools_master_list import SCHOOLS
except Exception:
    from schools_master_list import SCHOOLS


def _norm(s: str) -> str:
    normalized = unicodedata.normalize("NFKD", s or "")
    normalized = "".join(ch for ch in normalized if not unicodedata.combining(ch))
    normalized = normalized.upper()
    normalized = re.sub(r"[^A-Z0-9\s]", " ", normalized)
    normalized = re.sub(r"\s+", " ", normalized).strip()
    return normalized


def all_schools() -> Dict[str, Dict[str, Any]]:
    return SCHOOLS


def get_school(key: str) -> Optional[Dict[str, Any]]:
    k = (key or "").strip().lower()
    return SCHOOLS.get(k)


def get_school_email(key: str) -> Optional[str]:
    school = get_school(key)
    if not school:
        return None
    return school.get("email")


def find_school_key_by_text(text: str) -> Optional[str]:
    hay = _norm(text)
    for key, school in SCHOOLS.items():
        needles: List[str] = []
        name = (school.get("name") or "").strip()
        if name:
            needles.append(name)
        aliases = school.get("aliases") or []
        if isinstance(aliases, (list, tuple)):
            needles.extend([str(a) for a in aliases if str(a).strip()])
        for n in needles:
            if _norm(n) in hay:
                return key
    return None


def find_school_by_text(text: str) -> Optional[Tuple[str, Dict[str, Any]]]:
    key = find_school_key_by_text(text)
    if not key:
        return None
    school = get_school(key)
    if not school:
        return None
    return key, school

