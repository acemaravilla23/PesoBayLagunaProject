import re
from collections import Counter
from typing import Dict, List

try:
    import spacy
    _spacy_nlp = spacy.load("en_core_web_sm")
except Exception:  # pragma: no cover - optional dependency fallback
    _spacy_nlp = None


def extract(text: str) -> Dict[str, List[str]]:
    """
    Extract simple NLP features:
    - If spaCy is available, return named entities and keywords.
    - Otherwise, return naive keyword list.
    """
    if _spacy_nlp:
        doc = _spacy_nlp(text)
        entities = [f"{ent.label_}:{ent.text}" for ent in doc.ents]
        keywords = [t.lemma_.lower() for t in doc if t.is_alpha and not t.is_stop]
    else:
        tokens = re.findall(r"\b[a-zA-Z]{4,}\b", text.lower())
        keywords = [w for w, _ in Counter(tokens).most_common(10)]
        entities = []

    return {"entities": entities[:20], "keywords": keywords[:10]}
