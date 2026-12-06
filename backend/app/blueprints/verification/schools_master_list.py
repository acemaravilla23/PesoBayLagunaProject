from __future__ import annotations

from typing import Any, Dict

LSPU = "lspu"
LSPU_EMAIL = "registrar@lspu.edu.ph"

LU = "lu"
LU_EMAIL = "registrar@lu.edu.ph"

SCHOOLS: Dict[str, Dict[str, Any]] = {
    LSPU: {
        "name": "Laguna State Polytechnic University",
        "email": LSPU_EMAIL,
        "aliases": ["LAGUNA STATE POLYTECHNIC UNIVERSITY", "LSPU"],
        "municipality": None,
        "province": "Laguna",
    },
    LU: {
        "name": "Laguna University",
        "email": LU_EMAIL,
        "aliases": ["LAGUNA UNIVERSITY", "LU"],
        "municipality": None,
        "province": "Laguna",
    },
}

